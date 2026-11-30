<?php
/**
 * Title: Article card grid
 * Slug: twentytwentyfive/template-query-loop
 * Categories: query
 * Block Types: core/query
 * Description: Responsive grid of article cards used on the home page, archives and search.
 */
?>
<!-- wp:query {"query":{"perPage":9,"pages":0,"offset":0,"postType":"post","order":"desc","orderBy":"date","author":"","search":"","exclude":[],"sticky":"","inherit":true,"taxQuery":null,"parents":[]},"className":"dmb-query","layout":{"type":"default"}} -->
<div class="wp-block-query dmb-query">
	<!-- wp:post-template {"className":"dmb-grid","layout":{"type":"default"}} -->
		<!-- wp:group {"tagName":"article","className":"dmb-card","layout":{"type":"default"}} -->
		<article class="wp-block-group dmb-card">
			<!-- wp:post-featured-image {"isLink":true,"aspectRatio":"16/9","sizeSlug":"medium_large","className":"dmb-card-media"} /-->
			<!-- wp:group {"className":"dmb-card-body","layout":{"type":"default"}} -->
			<div class="wp-block-group dmb-card-body">
				<!-- wp:post-terms {"term":"category","className":"dmb-card-cat"} /-->
				<!-- wp:post-title {"level":3,"isLink":true,"className":"dmb-card-title"} /-->
				<!-- wp:post-excerpt {"excerptLength":24,"className":"dmb-card-excerpt"} /-->
				<!-- wp:group {"className":"dmb-card-meta","layout":{"type":"default"}} -->
				<div class="wp-block-group dmb-card-meta">
					<!-- wp:post-date {"format":"M j, Y","className":"dmb-date-rt"} /-->
				</div>
				<!-- /wp:group -->
			</div>
			<!-- /wp:group -->
		</article>
		<!-- /wp:group -->
	<!-- /wp:post-template -->

	<!-- wp:query-no-results -->
	<!-- wp:group {"className":"dmb-empty","layout":{"type":"default"}} -->
	<div class="wp-block-group dmb-empty">
		<!-- wp:paragraph -->
		<p>No articles matched. Try a different search term or browse the topics in the menu.</p>
		<!-- /wp:paragraph -->
		<!-- wp:search {"label":"Search","showLabel":false,"placeholder":"Search articles…","buttonText":"Search"} /-->
	</div>
	<!-- /wp:group -->
	<!-- /wp:query-no-results -->

	<!-- wp:query-pagination {"paginationArrow":"arrow","className":"dmb-pagination","layout":{"type":"flex","justifyContent":"center"}} -->
		<!-- wp:query-pagination-previous {"label":"Newer"} /-->
		<!-- wp:query-pagination-numbers /-->
		<!-- wp:query-pagination-next {"label":"Older"} /-->
	<!-- /wp:query-pagination -->
</div>
<!-- /wp:query -->
