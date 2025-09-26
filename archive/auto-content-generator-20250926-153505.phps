<?php
/*
Plugin Name: Auto Content Generator
Plugin URI: http://yourwebsite.com/
Description: A plugin that fetches trending topics, generates content using OpenAI, and posts it to your WordPress site.
Version: 1.0
Author: Matt Campos
Author URI: http://MoxieProse.com/
License: GPL2
*/

function get_trending_topics() {
    $trending_url = "https://trends.google.com/trends/api/dailytrends?hl=en-US&geo=US";
    $response = file_get_contents($trending_url);

    if ($response === false) {
        return []; // Return an empty array if the API call fails
    }
    $json = json_decode(substr($response, 5), true); // Remove the starting garbage characters

    // Extract trending topics
    $trending_topics = [];
    if (isset($json['default']['trendingSearchesDays'][0]['trendingSearches'])) {
        foreach ($json['default']['trendingSearchesDays'][0]['trendingSearches'] as $trend) {
            $trending_topics[] = $trend['title']['query'];
        }
    }
    return $trending_topics;
}

function generate_article_gemini($category, $topics) {
    $api_key = 'AIzaSyDCdM7qYJeYlWDdpCqRefX72_YCg5wpcjQ';
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$api_key}";

    // Convert the topics array into a formatted string for the prompt
    $formattedTopics = '';
    foreach ($topics as $index => $topic) {
        $formattedTopics .= ($index + 1) . ". " . $topic . "<br>\n";
    }

    $prompt = <<<EOD
I want to create a comprehensive, SEO-friendly article in the "$category" category, explicitly excluding sports-related topics. Below are several potential topics. Please evaluate them and choose the one with the best SEO potential. Write an engaging, well-structured, and informative article on the selected topic. Additionally, provide a list of keywords and categories, ensuring that each keyword and category is a single word.

Here are the potential topics:
$formattedTopics

**Important Requirements**:
1. The article **Make this article as long as possible**. Ensure each paragraph is at least 4 sentences, and the article should include multiple sections, each with a minimum of 4 paragraphs.
2. Break down the content into the following sections:
   - **Introduction**: Introduce the topic, its relevance, and why it’s important.
   - **Main Content**: Cover the topic in-depth, using at least three major headings (<h2>), with each heading having multiple paragraphs. Include background information, current trends, comparisons, or case studies.
   - **Conclusion**: Summarize the key points and include a call to action for the reader.
3. Use appropriate HTML tags: <h2> for major headings, <p> for paragraphs, and the specified <img> tag for images.
4. Provide a search term for an image, excluding any mention of people's names.
   - Include a general search term for finding a common image related to the topic, also excluding any mention of people's names.
5. Ensure the content is original, well-researched, and includes references for any data, quotes, or statistics used. References should be properly cited and linked using HTML <a> tags.
6. **List of Keywords and Categories**: Provide a list of keywords and categories relevant to the topic, ensuring each keyword and category is a single word.
7. Make sure the response is formatted correctly for JSON, and that all HTML is properly escaped.
8. **Additionally, format the response as a JSON object** with the following structure:
   ```json
   {
       "title": "Title of the Article",
       "articleSearchTerm": "Relevant search term for the article topic",
       "imageSearchTerm": "Relevant search term for finding an image",
       "keywords": ["keyword1", "keyword2", "keyword3"],
       "categories": ["category1", "category2", "category3"],
       "article": [
           {
               "section": "Introduction",
               "paragraphs": [
                   {"content": "First paragraph content."},
                   {"content": "Second paragraph content."},
                   {"content": "Third paragraph content."}
               ]
           },
           {
               "section": "Main Content",
               "paragraphs": [
                   {"content": "Content for the first subheading."},
                   {"content": "More content under the same subheading."},
                   {"content": "Content under a different subheading."}
               ]
           },
           {
               "section": "Conclusion",
               "paragraphs": [
                   {"content": "Conclusion paragraph 1."},
                   {"content": "Conclusion paragraph 2."}
               ]
           }
       ]
   }
EOD;

    $data = array(
        "contents" => array(
            array(
                "role" => "user",
                "parts" => array(
                    array(
                        "text" => $prompt
                    )
                )
            )
        )
    );

    $json_data = json_encode($data);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);

    if(curl_errno($ch)) {
        echo 'Curl error: ' . curl_error($ch);
    }

    $response = json_decode($response, true);
    $json_string = $response['candidates'][0]['content']['parts'][0]['text'];
    $json_string = str_replace(["json", "```"], "", $json_string);
    $json_string = trim($json_string);
    json_encode($json_string);
    return json_decode($json_string, true);
}

function generateArticleJson($prompt) {
    $api_key = 'AIzaSyDCdM7qYJeYlWDdpCqRefX72_YCg5wpcjQ';
    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$api_key}";

    $data = array(
        "contents" => array(
            array(
                "role" => "user",
                "parts" => array(
                    array(
                        "text" => $prompt
                    )
                )
            )
        ),
        "generationConfig" => array(
            "maxOutputTokens" => 8192,
            "temperature" => 0.5,
        )
    );

    $json_data = json_encode($data);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);

    if (curl_errno($ch)) {
        echo 'Curl error: ' . curl_error($ch);
    }

    $response = json_decode($response, true);
    $json_string = $response['candidates'][0]['content']['parts'][0]['text'];
    $json_string = str_replace(["json", "```"], "", $json_string);
    $json_string = trim($json_string);
    json_encode($json_string);
    return json_decode($json_string, true);
}

function generateArticle($prompt) {
    $api_key = 'AIzaSyDCdM7qYJeYlWDdpCqRefX72_YCg5wpcjQ';
    $url = "https://generativelanguage.googleapis.com/v1/models/gemini-pro:generateContent?key={$api_key}";

    $data = array(
        "contents" => array(
            array(
                "role" => "user",
                "parts" => array(
                    array(
                        "text" => $prompt
                    )
                )
            )
        ),
        "generationConfig" => array(
            "maxOutputTokens" => 8192,
            "temperature" => 0.5,
        )
    );

    $json_data = json_encode($data);
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Content-Type: application/json'));
    curl_setopt($ch, CURLOPT_POSTFIELDS, $json_data);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    $response = curl_exec($ch);
    curl_close($ch);

    if (curl_errno($ch)) {
        echo 'Curl error: ' . curl_error($ch);
    }

    $response = json_decode($response, true);

    return $response['candidates'][0]['content']['parts'][0]['text'];
}
function searchPexelsImage($query) {
    $apiKey = 'pWg8YRbLlOuNyQvSprkMKART8pEmgVPAUa6o0YWdKIwfynRyULlU2WvK';
    $url = "https://api.pexels.com/v1/search?query=" . urlencode($query) . "&per_page=1";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Authorization: $apiKey"
    ]);

    $response = curl_exec($ch);

    if ($response === false) {
        return 'Error: ' . curl_error($ch);
    }

    curl_close($ch);

    $data = json_decode($response, true);

    if (isset($data['photos'][0]['src']['original'])) {
        $image['photog_url'] = $data['photos'][0]['photographer_url'];
        $image['photog_name'] = $data['photos'][0]['photographer'];
        $image['src'] = $data['photos'][0]['src']['large'];
        $image['landscape'] = $data['photos'][0]['src']['landscape'];
        return $image;
    } else {
        return false;
    }
}

function isValidUrl($url) {
    return filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function removeImageTags($htmlContent) {
    $pattern = '/<img[^>]*>/i';
    return preg_replace($pattern, '', $htmlContent);
}

function countWords($article) {
    return str_word_count(strip_tags($article));
}

// Main function that fetches topics, generates articles, and posts them
function auto_generate_and_post_articles($category = "Entertainment", $topics = []) {
    // If no custom topics are provided, fetch trending topics
    if($topics === []) {
        $topics = get_trending_topics();
    } else {
        $topics = [$topics];
    }
    $initialArticle = generate_article_gemini($category, $topics);

    if (!$initialArticle) {
        echo "Error generating article.";
        return;
    }

    $prompts = [];

    foreach ($initialArticle['article'] as $section) {
        $section_title = $section['section'];
        $existing_paragraphs = [];

        // Collect all existing paragraphs for the section
        foreach ($section['paragraphs'] as $paragraph) {
            $existing_paragraphs[] = $paragraph['content'];
        }

        // Convert paragraphs to a format for the prompt
        $formatted_paragraphs = json_encode($existing_paragraphs, JSON_PRETTY_PRINT);

        // Build the prompt
        $prompts[] = <<<EOD
    You are a skilled writer tasked with expanding and enriching the content of an article section. Below is the current content of the section titled "$section_title". Your goal is to make this section longer and more detailed by adding relevant information, examples, and explanations while maintaining the original context and tone.
    **Article Title**: {$initialArticle['title']}
    **Section Title**: $section_title
    
    **Current Content**:
    $formatted_paragraphs
    
    **Instructions**:
    1. Expand on the existing content by adding more detail, explanations, and context where appropriate.
    2. Keep the tone consistent with the original content.
    3. Ensure that any new information added is relevant and adds value to the reader.
    4. Add at least 2-3 new paragraphs to the section. Each paragraph should be at least 3-4 sentences long.
    5. Maintain the structure and flow of the section while enhancing the depth of the content.
    6. Include examples, case studies, or statistics to support your points.
    7. Provide references or citations for any data or quotes used in the expanded content.
    8. Try to get to a word count of at least 400 words. Make this section as long as possible.
    9. Return the updated section content in the following JSON format:
    
    ```json
    {
        "section": "$section_title",
        "paragraphs": [
            {"content": "Expanded paragraph 1"},
            {"content": "Expanded paragraph 2"},
            {"content": "Expanded paragraph 3"},
            {"content": "Expanded paragraph 4"},
            ...
        ]
    }
    EOD;
    }

    foreach ($prompts as $existing_prompt) {
        $new_section = generateArticleJson($existing_prompt);
        // Find the section in the original data and replace it with the updated content
        foreach ($initialArticle['article'] as &$article_section) {
            if ($article_section['section'] === $new_section['section']) {
                // Replace the paragraphs with the updated content
                $article_section['paragraphs'] = $new_section['paragraphs'];
                break;  // Exit the loop once the section is replaced
            }
        }
        unset($article_section);
    }

    $ignore = ['Introduction', 'Main Content', 'Conclusion'];
    $article = "<h1>" . $initialArticle['title'] . "</h1>\n";
    foreach ($initialArticle['article'] as $section) {
        // Add the section title
        if(!in_array($section['section'], $ignore)) {
            $article .= "<h2>" . $section['section'] . "</h2>\n";
        }
        // Iterate over each paragraph within the section
        foreach ($section['paragraphs'] as $paragraph) {
            // Add each paragraph content
            $article .= "<p>" . $paragraph['content'] . "</p>\n";
        }
    }
    $image = searchPexelsImage($initialArticle['imageSearchTerm']);
    $img_url = $image['src'];
    $initialArticle['article_text'] .= $article;
    if ($img_url && isValidUrl($img_url)) {
        $initialArticle['article_image'] = $img_url;
        $initialArticle['article_image_ls'] = $img_url;
        $initialArticle['article_text'] .= "<br><br><img src='$img_url' alt='Image related to the article' />";
        $initialArticle['article_text'] .= "<br><br>Photo by <a target='_blank' href='{$image['photog_url']}'>{$image['photog_name']}</a> on Pexels<br><br>";
    } else {
        $img_url = searchPexelsImage($initialArticle['articleSearchTerm']);
        if (isValidUrl($img_url)) {
            $initialArticle['article_image'] = $img_url;
            $initialArticle['article_image_ls'] = $img_url;
            $initialArticle['article_text'] .= "<br><br><img src='$img_url' alt='Image related to the article' />";
            $initialArticle['article_text'] .= "<br>Photo by <a target='_blank' href='{$image['photog_url']}'>{$image['photog_name']}</a> on Pexels<br><br>";
        }
    }
    /*
    if ($initialArticle) {
        print_r($initialArticle);
    } else {
        echo "Error generating article.";
    }
    */
    if ($initialArticle) {
        post_to_wordpress($initialArticle);
    } else {
        echo "Error generating article.";
    }
}

function upload_image_and_set_featured($post_id, $image_url) {
    // Parse the URL to get the path
    $url_path = parse_url($image_url, PHP_URL_PATH);
    // Get the image file name
    $file_name = basename($url_path);
    // Download the image
    $upload_dir = wp_upload_dir();
    $image_data = file_get_contents($image_url);

    if ($image_data === false) {
        error_log("Failed to download image: $image_url");
        return false;
    }

    // Save the image to the uploads directory
    $file_path = $upload_dir['path'] . '/' . $file_name;
    file_put_contents($file_path, $image_data);

    // Check the file type and create the attachment
    $wp_filetype = wp_check_filetype($file_name, null);
    $attachment = array(
        'post_mime_type' => $wp_filetype['type'],
        'post_title'     => sanitize_file_name($file_name),
        'post_content'   => '',
        'post_status'    => 'inherit',
        'post_excerpt'   => 'Image description here', // This is the caption
    );

    // Insert the attachment
    $attach_id = wp_insert_attachment($attachment, $file_path, $post_id);
    require_once(ABSPATH . 'wp-admin/includes/image.php');
    $attach_data = wp_generate_attachment_metadata($attach_id, $file_path);
    wp_update_attachment_metadata($attach_id, $attach_data);

    // Set image title, description, and alt text
    $image_title = 'Image Title Here'; // You can set this dynamically
    $image_description = $image_url; // You can set this dynamically
    $image_alt = 'Alt text here'; // You can set this dynamically

    // Update the attachment post with the title and description
    wp_update_post(array(
        'ID'           => $attach_id,
        'post_title'   => $image_title,
        'post_content' => $image_description,
    ));

    // Set the image alt text
    update_post_meta($attach_id, '_wp_attachment_image_alt', $image_alt);

    // Set the image as the featured image (post thumbnail)
    set_post_thumbnail($post_id, $attach_id);
}

function post_to_wordpress($article) {
    if (!$article || !isset($article['title']) || !isset($article['article_text'])) {
        error_log("Invalid article data");
        return false;
    }

    $title = $article['title'];
    $content = $article['article_text'];

    // Define the categories and tags
    $categories = $article['categories'] ?? ['Entertainment'];
    $tags = $article['keywords'] ?? [];

    // Get the category IDs by category names
    $category_ids = [];
    foreach ($categories as $category) {
        $category_id = get_cat_ID($category);
        if ($category_id) {
            $category_ids[] = $category_id;
        } else {
            // If the category does not exist, create it
            $new_category_id = wp_create_category($category);
            if (!is_wp_error($new_category_id)) {
                $category_ids[] = $new_category_id;
            }
        }
    }

    $post_data = [
        'post_title'   => sanitize_text_field($title),
        'post_content' => wp_kses_post($content),
        'post_status'  => 'draft', // Change to 'publish' if you want to auto-publish
        'post_author'  => rand(2,3),       // Adjust the author ID if necessary
        'post_category' => $category_ids, // Assign categories to the post
        'tags_input'   => $tags // Assign tags to the post
    ];

    // Insert the post into the database
    $post_id = wp_insert_post($post_data);

    if (is_wp_error($post_id)) {
        // Handle errors if any
        error_log("Failed to create post: " . $post_id->get_error_message());
        return false;
    } else {
        if ($post_id) {
            // Upload and set the featured image
            if (isset($article['article_image'])) {
                $image_url = $article['article_image_ls'];
                upload_image_and_set_featured($post_id, $image_url);
            }

            // Generate the post URL
            $post_url = get_permalink($post_id);
            echo "<p>Article has been generated and posted. <a href='$post_url' target='_blank'>View Post</a></p>";
        } else {
            echo "<p>Error generating article.</p>";
        }
    }
}

function acg_add_admin_menu() {
    add_menu_page(
        'Auto Content Generator', // Page title
        'Auto Content Generator', // Menu title
        'manage_options',         // Capability
        'acg-admin-page',         // Menu slug
        'acg_admin_page',         // Callback function
        'dashicons-admin-post',   // Icon
        6                         // Position
    );
}

add_action('admin_menu', 'acg_add_admin_menu');

function acg_admin_page() {
    echo '<div class="wrap">';
    echo '<h1>Auto Content Generator</h1>';
    echo '<p>Select a category and enter a topic to generate an article based on that topic.</p>';

    // Fetch the list of categories
    $categories = get_categories(['hide_empty' => 0]);

    // Generate the dropdown
    echo '<form method="post" action="">';
    echo '<select name="custom_category" style="width: 100%; padding: 10px; margin-bottom: 10px; font-size: 16px;">';
    foreach ($categories as $category) {
        echo '<option value="' . esc_attr($category->term_id) . '">' . esc_html($category->name) . '</option>';
    }
    echo '</select>';

    echo '<input type="text" name="custom_topic" placeholder="Enter a topic" style="width: 100%; padding: 10px; margin-bottom: 10px; font-size: 16px;" />';
    submit_button('Generate Article');
    echo '</form>';

    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        if (!empty($_POST['custom_topic']) && !empty($_POST['custom_category'])) {
            $custom_topic = sanitize_text_field($_POST['custom_topic']);
            $custom_category = sanitize_text_field($_POST['custom_category']);
            auto_generate_and_post_articles($custom_category, $custom_topic);
        } else {
            auto_generate_and_post_articles();
        }
    }

    echo '</div>';
}




// Uncomment to schedule this to run at intervals using WP Cron
// if (!wp_next_scheduled('auto_generate_and_post_articles_event')) {
//     wp_schedule_event(time(), 'hourly', 'auto_generate_and_post_articles_event');
// }
// add_action('auto_generate_and_post_articles_event', 'auto_generate_and_post_articles');
