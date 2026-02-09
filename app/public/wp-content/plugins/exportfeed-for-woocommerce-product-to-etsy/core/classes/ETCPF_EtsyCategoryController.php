<?php 
class EtsyCategoryController
{
    public function getCategory($search_term) {
        try {
            global $wpdb;
            $etsy_category_table = 'wp_etcpf_categories';
            $query = $wpdb->prepare(
                "SELECT * FROM $etsy_category_table WHERE category_name LIKE %s LIMIT 20",
                '%' . $wpdb->esc_like($search_term) . '%'
            );
            $categories = $wpdb->get_results($query);

            // Transform the categories to a WordPress-like structure
            $categories = array_map(function($category) {
                return [
                    'id' => $category->category_id,
                    'name' => $category->category_name,
                    'taxonomy_id' => $category->taxonomy_id,
					'paths'=>$category->category_path,
                    'full_path_taxonomy_ids' => $category->full_path_taxonomy_ids,
                    'formatted_title' => $this->formatTitle($category->full_path_taxonomy_ids) // Call formatTitle directly
                ];
            }, $categories);

            return [
                'success' => true,
                'data' => $categories
            ];
        } catch (Exception $e) {
            return [
                'success'=> false,
                'message'=> $e->getMessage()
            ];
        }
    }

    private function formatTitle($full_path) {
        $paths = explode(',', $full_path);
        $categories = []; // Initialize an array to hold category names

        // Fetch category names based on IDs
        foreach ($paths as $path) {
            $category = $this->getCategoryById(trim($path)); // Assuming you have a method to get category by ID
            if ($category) {
                $categories[$path] = $category->category_name;
            }
        }

        return implode(" >> ", $categories); // Join the category names with " >> "
    }

    private function getCategoryById($category_id) {
        global $wpdb;
        $etsy_category_table = 'wp_etcpf_categories';
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $etsy_category_table WHERE category_id = %s", $category_id));
    }
}