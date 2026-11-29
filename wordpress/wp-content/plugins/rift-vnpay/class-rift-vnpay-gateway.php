<?php

defined( 'ABSPATH' ) || exit;

final class RIFT_VNPAY_Gateway extends WC_Payment_Gateway {
	private const PAYMENT_URL = 'https://sandbox.vnpayment.vn/paymentv2/vpcpay.html';
	private const REFERENCE   = '_rift_vnpay_reference';
	private const AMOUNT      = '_rift_vnpay_amount';
	private const CREATED     = '_rift_vnpay_created';
	private const EXPIRES     = '_rift_vnpay_expires';
	private const TERMINAL    = '_rift_vnpay_terminal';

	public function __construct() {
		$this->id                 = 'rift_vnpay';
		$this->method_title       = 'VNPAY Sandbox';
		$this->method_description = 'Thử thanh toán VNPAY trên WooCommerce. Cấu hình mã website và khóa Sandbox phía máy chủ.';
		$this->has_fields         = false;
		$this->supports           = array( 'products' );
		$this->form_fields        = array(
			'enabled' => array(
				'title'   => 'Kích hoạt',
				'label'   => 'Bật VNPAY Sandbox',
				'type'    => 'checkbox',
				'default' => 'no',
			),
		);
		$this->init_settings();
		$this->enabled     = $this->get_option( 'enabled' );
		$this->title       = 'VNPAY Sandbox';
		$this->description = 'Thanh toán thử trên VNPAY Sandbox, không thu tiền thật.';

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_api_rift_vnpay_ipn', array( $this, 'ipn' ) );
		add_action( 'woocommerce_api_rift_vnpay_return', array( $this, 'customer_return' ) );
	}

	public function admin_options() {
		parent::admin_options();
		printf( '<p>%s <code>%s</code></p>', 'Địa chỉ IPN để cấu hình tại VNPAY:', esc_html( WC()->api_request_url( 'rift_vnpay_ipn' ) ) );
		if ( ! $this->configured() ) {
			echo '<p><strong>Chưa cấu hình thông tin Sandbox. Phương thức chưa xuất hiện tại thanh toán.</strong></p>';
		}
	}

	public function is_available() {
		return parent::is_available() && 'VND' === get_woocommerce_currency() && $this->configured();
	}

	private function setting( $key ) {
		return trim( (string) ( defined( $key ) ? constant( $key ) : getenv( $key ) ) );
	}

	private function configured() {
		return 1 === preg_match( '/^[A-Za-z0-9]{8}$/D', $this->setting( 'RIFT_VNPAY_TMN_CODE' ) )
			&& '' !== $this->setting( 'RIFT_VNPAY_HASH_SECRET' );
	}

	private function amount( $order ) {
		$total = $order->get_total();
		if ( 'VND' !== $order->get_currency() || ! preg_match( '/^[0-9]{1,10}(?:\.0+)?$/D', $total ) || (int) $total < 1 ) {
			return '';
		}
		return (string) ( (int) $total * 100 );
	}

	private function query( $fields ) {
		ksort( $fields, SORT_STRING );
		return http_build_query( $fields, '', '&', PHP_QUERY_RFC1738 );
	}

	private function signature( $fields ) {
		return hash_hmac( 'sha512', $this->query( $fields ), $this->setting( 'RIFT_VNPAY_HASH_SECRET' ) );
	}

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );
		if ( ! $this->is_available() || ! $order || $this->id !== $order->get_payment_method() || ! $order->needs_payment() || '' === $this->amount( $order ) ) {
			wc_add_notice( 'VNPAY Sandbox chưa sẵn sàng cho đơn hàng này.', 'error' );
			return array( 'result' => 'failure' );
		}

		$lock = $this->lock( $order_id );
		if ( ! $lock ) {
			wc_add_notice( 'Đơn hàng đang được xử lý. Vui lòng tải lại trang để xem trạng thái.', 'error' );
			return array( 'result' => 'failure' );
		}

		try {
			$order = wc_get_order( $order_id );
			if ( ! $order || $this->id !== $order->get_payment_method() || ! $order->needs_payment() || '' === $this->amount( $order ) ) {
				wc_add_notice( 'Đơn hàng này không còn ở trạng thái chờ thanh toán.', 'error' );
				return array( 'result' => 'failure' );
			}
			$terminal = $this->setting( 'RIFT_VNPAY_TMN_CODE' );
			$amount   = $this->amount( $order );
			$now      = time();
			$current_reference = (string) $order->get_meta( self::REFERENCE );
			if ( $current_reference ) {
				if ( (int) $order->get_meta( self::EXPIRES ) <= $now || (string) $order->get_meta( self::AMOUNT ) !== $amount || (string) $order->get_meta( self::TERMINAL ) !== $terminal ) {
					wc_add_notice( 'Phiên VNPAY đã hết hạn hoặc thông tin đơn đã thay đổi. Vui lòng kiểm tra giao dịch hiện tại trước khi đặt đơn mới.', 'error' );
					return array( 'result' => 'failure' );
				}
			} else {
				$current_reference = $order_id . 'R' . strtoupper( bin2hex( random_bytes( 8 ) ) );
				$order->update_meta_data( self::REFERENCE, $current_reference );
				$order->update_meta_data( self::AMOUNT, $amount );
				$order->update_meta_data( self::CREATED, $now );
				$order->update_meta_data( self::EXPIRES, $now + 15 * MINUTE_IN_SECONDS );
				$order->update_meta_data( self::TERMINAL, $terminal );
				$order->save();
			}

			$return_url = add_query_arg(
				array( 'order_id' => $order_id, 'key' => $order->get_order_key() ),
				WC()->api_request_url( 'rift_vnpay_return' )
			);
			$timezone = new DateTimeZone( 'Asia/Ho_Chi_Minh' );
			$fields = array(
				'vnp_Version'    => '2.1.0',
				'vnp_Command'    => 'pay',
				'vnp_TmnCode'    => $terminal,
				'vnp_Amount'     => $amount,
				'vnp_CurrCode'   => 'VND',
				'vnp_TxnRef'     => $current_reference,
				'vnp_OrderInfo'  => 'RIFT Sandbox order ' . $order_id,
				'vnp_OrderType'  => 'other',
				'vnp_Locale'     => 'vn',
				'vnp_IpAddr'     => filter_var( $_SERVER['REMOTE_ADDR'] ?? '', FILTER_VALIDATE_IP ) ?: '127.0.0.1',
				'vnp_CreateDate' => wp_date( 'YmdHis', (int) $order->get_meta( self::CREATED ), $timezone ),
				'vnp_ExpireDate' => wp_date( 'YmdHis', (int) $order->get_meta( self::EXPIRES ), $timezone ),
				'vnp_ReturnUrl'  => $return_url,
			);
			return array(
				'result'   => 'success',
				'redirect' => self::PAYMENT_URL . '?' . $this->query( $fields ) . '&vnp_SecureHash=' . $this->signature( $fields ),
			);
		} finally {
			$this->unlock( $lock );
		}
	}

	private function request_fields() {
		$fields = array();
		foreach ( $_GET as $key => $value ) {
			if ( ! str_starts_with( $key, 'vnp_' ) || 'vnp_SecureHashType' === $key ) {
				continue;
			}
			if ( ! is_string( $value ) ) {
				return array();
			}
			$fields[ $key ] = wp_unslash( $value );
		}
		return $fields;
	}

	private function matches_order( $order, $fields ) {
		return $order && $this->id === $order->get_payment_method()
			&& (string) $order->get_meta( self::REFERENCE ) === $fields['vnp_TxnRef']
			&& (string) $order->get_meta( self::TERMINAL ) === $fields['vnp_TmnCode'];
	}

	public function ipn() {
		$result = $this->process_ipn( $this->request_fields() );
		wp_send_json( array( 'RspCode' => $result[0], 'Message' => $result[1] ) );
	}

	private function process_ipn( $fields ) {
		$signature = strtolower( $fields['vnp_SecureHash'] ?? '' );
		unset( $fields['vnp_SecureHash'] );
		if ( ! $this->configured() || ! preg_match( '/^[a-f0-9]{128}$/D', $signature ) || ! hash_equals( $this->signature( $fields ), $signature ) ) {
			return array( '97', 'Invalid Checksum' );
		}
		if ( ( $fields['vnp_TmnCode'] ?? '' ) !== $this->setting( 'RIFT_VNPAY_TMN_CODE' ) || ! preg_match( '/^([1-9][0-9]{0,14})R[A-F0-9]{16}$/D', $fields['vnp_TxnRef'] ?? '', $matches ) ) {
			return array( '01', 'Order not found' );
		}

		$id   = (int) $matches[1];
		$lock = $this->lock( $id );
		if ( ! $lock ) {
			return array( '99', 'Order update in progress' );
		}
		try {
			$order = wc_get_order( $id );
			if ( ! $this->matches_order( $order, $fields ) ) {
				return array( '01', 'Order not found' );
			}
			$amount = (string) $order->get_meta( self::AMOUNT );
			if ( '' === $amount || $amount !== ( $fields['vnp_Amount'] ?? '' ) || $amount !== $this->amount( $order ) ) {
				return array( '04', 'Invalid amount' );
			}
			if ( $order->is_paid() || $order->has_status( array( 'cancelled', 'refunded' ) ) ) {
				return array( '02', 'Order already confirmed or closed' );
			}
			$response = $fields['vnp_ResponseCode'] ?? '';
			$status   = $fields['vnp_TransactionStatus'] ?? '';
			if ( ! preg_match( '/^[0-9]{2}$/D', $response ) || ! preg_match( '/^[0-9]{2}$/D', $status ) ) {
				return array( '99', 'Invalid transaction status' );
			}
			if ( '00' === $response && '00' === $status ) {
				$transaction = $fields['vnp_TransactionNo'] ?? '';
				if ( ! preg_match( '/^[0-9]{1,20}$/D', $transaction ) || 0 === (int) $transaction ) {
					return array( '99', 'Invalid transaction number' );
				}
				if ( ! $order->has_status( array( 'pending', 'on-hold', 'failed' ) ) || ! $order->payment_complete( $transaction ) || ! $order->is_paid() ) {
					return array( '99', 'Order update failed' );
				}
			} elseif ( '02' === $status && $order->has_status( 'pending' ) ) {
				$order->update_status( 'failed', 'VNPAY Sandbox thông báo giao dịch không thành công.' );
			}
			return array( '00', 'Confirm Success' );
		} finally {
			$this->unlock( $lock );
		}
	}

	private function lock( $id ) {
		global $wpdb;
		$name = 'rift_vnpay_lock_' . $id;
		// INSERT IGNORE acquires the lock only when the unique option_name row is inserted.
		$created = $wpdb->query( $wpdb->prepare(
			"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')",
			$name,
			(string) time()
		) );
		return 1 === $created ? $name : '';
	}

	private function unlock( $name ) {
		delete_option( $name );
	}

	public function customer_return() {
		$id = isset( $_GET['order_id'] ) && is_string( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$key = isset( $_GET['key'] ) && is_string( $_GET['key'] ) ? wc_clean( wp_unslash( $_GET['key'] ) ) : '';
		$order = wc_get_order( $id );
		if ( ! $order || $this->id !== $order->get_payment_method() || '' === $key || ! hash_equals( $order->get_order_key(), $key ) ) {
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}
		wp_safe_redirect( $this->get_return_url( $order ) );
		exit;
	}
}
