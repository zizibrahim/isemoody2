<div id="etsyCategories">
	<?php
	function renderCategoryTree( $categories, $depth = 0 ) {
		$html = '';
		foreach ( $categories as $category ) {
			$padding = 10 + $depth * 20; // Adjust padding for levels

			$html .= "<div class='category-item' data-depth='{$depth}' style='padding-left: {$padding}px; margin-bottom: 10px;'>\n";
			$html .= "<input type='radio' name='etsy_category' value='" . esc_attr( $category->category_path . ':' . $category->taxonomy_id ) . "' onclick='etcpf_etsy_cat_tree(this, {$depth}, \"" . esc_html( $category->category_path ) . '", "' . esc_html( $category->full_path_taxonomy_ids ) . "\")' />\n";
			$html .= "<span class='category-name'>" . esc_html( $category->category_name ) . "</span>\n";

			if ( isset( $category->children ) && is_array( $category->children ) ) {
				$html .= "<div class='category-children' style='display: none;'>\n";
				$html .= renderCategoryTree( $category->children, $depth + 1 );
				$html .= "</div>\n";
			}

			$html .= "</div>\n";
		}
		return $html;
	}

	if ( is_array( $cpf_categories ) && ! empty( $cpf_categories ) ) {
		echo "<div class='category-container'>\n";
		echo renderCategoryTree( $cpf_categories );
		echo "</div>\n";
	} else {
		echo "<div id='fetch-etsy-category' style='padding-left: 18px;'> The Etsy Category has been Updated. <a href='#' onclick=\"fetchEtsyCategories()\">Re-fetch categories</a></div>";
	}
	?>
</div>

<style>

.category-item {
	padding: 5px 0;
	cursor: pointer;
	transition: background-color 0.3s ease; /* Smooth transition for hover effect */
}

.category-item:hover {
	background-color: #f5f5f5;
}

.category-name {
	margin-left: 5px;
}

.category-children {
	margin-left: 20px;
	margin-top: 10px;
	display: none; /* Hide children by default */
}
.category-container {
	max-height: 400px; /* Adjust as needed */
	margin-left: 20px;
	position: relative; /* Adjust positioning context if necessary */
}


input[type="radio"] {
	margin-right: 10px;
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
	function scrollToCategory(categoryItem) {
		const container = document.querySelector('.category-container'); // Adjust the selector if necessary
		if (container) {
			container.scrollTo({
				top: categoryItem.offsetTop - container.offsetTop,
				behavior: 'smooth'
			});
		}
	}

	function expandParents(element) {
		let parent = element.closest('.category-item');
		while (parent) {
			parent.style.display = 'block'; // Ensure parent is visible
			let nextSibling = parent.nextElementSibling;
			while (nextSibling.classList.contains('category-children')) {
				nextSibling.style.display = 'block'; // Ensure children are visible
				nextSibling = nextSibling.nextElementSibling;
			}
			parent = parent.previousElementSibling; // Move to the previous sibling
		}
	}

	document.querySelectorAll('.category-item input[type="radio"]').forEach(function (radio) {
		radio.addEventListener('change', function () {
			const categoryItem = this.closest('.category-item');
			if (categoryItem) {
				// Expand all parents of the checked item
				expandParents(categoryItem);

				// Scroll the checked item into view
				scrollToCategory(categoryItem);
			}
		});
	});

	// Add event listener to category items for expanding children
	document.querySelectorAll('.category-item').forEach(function (item) {
		item.addEventListener('click', function () {
			let childrenContainer = this.querySelector('.category-children');
			if (childrenContainer) {
				childrenContainer.style.display = (childrenContainer.style.display === 'none' || !childrenContainer.style.display) ? 'block' : 'none';
			}
		});
	});
});
	function fetchEtsyCategories() {
		jQuery.ajax({
			url: ajaxurl,
			type: 'post',
			data: {
				action: 'exportfeed_etsy',
				feedpath: ETCPF.cmdRefetchEtsyCategories,
				security: ETCPF.ETCPF_nonce,
			},
			success: function(response) {
				alert('Etsy categories have been fetched Successfully');
				document.getElementById('etcpf_cboxClose').click();
			},
			error: function() {
				alert('Error in fetching Etsy categories!');
			}
	});
	}
	
</script>
