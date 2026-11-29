<?php get_header(); ?>
<main id="main" class="page-main wrap">
<?php while(have_posts()):the_post(); ?>
    <div class="page-heading"><h1><?php the_title(); ?></h1></div>
    <div class="page-content <?php if(is_cart()||is_checkout()||is_account_page())echo 'commerce-content'; ?>"><?php the_content(); ?></div>
<?php endwhile; ?>
</main>
<?php get_footer(); ?>