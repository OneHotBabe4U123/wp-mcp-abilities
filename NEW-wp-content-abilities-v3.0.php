<?php
/**
 * Plugin Name: NEW WP Content Abilities v3.0
 * Plugin URI: https://iconsiouxfalls.com
 * Description: Professional WordPress abilities for complete content management via MCP (48 abilities)
 * Version: 3.0.0
 * Author: Icons Event Hall
 * License: GPL v2 or later
 * Requires Plugins: wp-mcp-adapter
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Register custom MCP ability categories
 * 
 * Must be registered in the wp_abilities_api_categories_init hook
 */
add_action('wp_abilities_api_categories_init', function() {
    // Register all required categories
    // Note: WordPress core has already registered 'site' and 'user' categories, we only register non-existent ones
    $categories = [
        'content' => ['label' => 'Content Management', 'description' => 'Content and post management abilities'],
        'taxonomy' => ['label' => 'Taxonomy', 'description' => 'Category and tag management abilities'],
        'media' => ['label' => 'Media Library', 'description' => 'Media upload and management abilities'],
        'comments' => ['label' => 'Comments', 'description' => 'Comment management abilities'],
        // 'site' is already registered by WordPress core, skip
        // 'user' is already registered by WordPress core, we use 'user' instead of 'users'
        'menus' => ['label' => 'Menus', 'description' => 'Menu management abilities'],
        'theme' => ['label' => 'Theme', 'description' => 'Theme management abilities'],
        'options' => ['label' => 'Options', 'description' => 'WordPress options management abilities'],
    ];
    
    foreach ($categories as $slug => $args) {
        if (function_exists('wp_register_ability_category')) {
            // Check if category already exists to avoid duplicate registration
            if (function_exists('wp_get_ability_category')) {
                $existing = wp_get_ability_category($slug);
                if ($existing) {
                    continue; // Category already exists, skip
                }
            }
            wp_register_ability_category($slug, $args);
        }
    }
});

/**
 * Register comprehensive content management abilities
 * Version 3.0 - 48 total abilities
 */
add_action('wp_abilities_api_init', function() {
    
    // ============================================================================
    // CONTENT MANAGEMENT (12 abilities)
    // ============================================================================
    
    // 1. List all posts
    wp_register_ability('content/list-posts', [
        'label' => 'List Posts',
        'description' => 'Retrieve all posts with filtering options',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'status' => [
                    'type' => 'string',
                    'description' => 'Post status filter',
                    'enum' => ['publish', 'draft', 'private', 'pending', 'trash', 'any'],
                    'default' => 'any'
                ],
                'limit' => [
                    'type' => 'integer',
                    'description' => 'Number of posts to retrieve',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100
                ],
                'author' => [
                    'type' => 'integer',
                    'description' => 'Filter by author ID'
                ],
                'category' => [
                    'type' => 'integer',
                    'description' => 'Filter by category ID'
                ]
            ]
        ],
        'execute_callback' => function($input) {
            $args = [
                'post_type' => 'post',
                'post_status' => $input['status'] ?? 'any',
                'numberposts' => $input['limit'] ?? 10
            ];
            
            if (isset($input['author'])) {
                $args['author'] = $input['author'];
            }
            if (isset($input['category'])) {
                $args['category'] = $input['category'];
            }
            
            $posts = get_posts($args);
            $result = [];
            
            foreach ($posts as $post) {
                $result[] = [
                    'ID' => $post->ID,
                    'post_title' => $post->post_title,
                    'post_status' => $post->post_status,
                    'post_date' => $post->post_date,
                    'post_excerpt' => $post->post_excerpt,
                    'post_author' => $post->post_author
                ];
            }
            
            return $result;
        },
        'permission_callback' => function() {
            return is_user_logged_in();
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 2. List all pages
    wp_register_ability('content/list-pages', [
        'label' => 'List Pages',
        'description' => 'Retrieve all pages',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'limit' => [
                    'type' => 'integer',
                    'description' => 'Number of pages to retrieve',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 100
                ],
                'parent' => [
                    'type' => 'integer',
                    'description' => 'Filter by parent page ID'
                ]
            ]
        ],
        'execute_callback' => function($input) {
            $args = [
                'number' => $input['limit'] ?? 20
            ];
            
            if (isset($input['parent'])) {
                $args['parent'] = $input['parent'];
            }
            
            $pages = get_pages($args);
            
            $result = [];
            foreach ($pages as $page) {
                $result[] = [
                    'ID' => $page->ID,
                    'post_title' => $page->post_title,
                    'post_status' => $page->post_status,
                    'post_date' => $page->post_date,
                    'post_parent' => $page->post_parent,
                    'guid' => $page->guid
                ];
            }
            
            return $result;
        },
        'permission_callback' => function() {
            return is_user_logged_in();
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 3. Create a post
    wp_register_ability('content/create-post', [
        'label' => 'Create Post',
        'description' => 'Create a new blog post',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'title' => [
                    'type' => 'string',
                    'description' => 'Post title',
                ],
                'content' => [
                    'type' => 'string',
                    'description' => 'Post content (HTML supported)',
                ],
                'status' => [
                    'type' => 'string',
                    'description' => 'Post status',
                    'enum' => ['publish', 'draft', 'private', 'pending'],
                    'default' => 'draft'
                ],
                'excerpt' => [
                    'type' => 'string',
                    'description' => 'Post excerpt'
                ],
                'categories' => [
                    'type' => 'array',
                    'items' => ['type' => 'integer'],
                    'description' => 'Array of category IDs'
                ],
                'tags' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'description' => 'Array of tag names'
                ]
            ],
            'required' => ['title', 'content']
        ],
        'execute_callback' => function($input) {
            $post_data = [
                'post_title' => sanitize_text_field($input['title']),
                'post_content' => wp_kses_post($input['content']),
                'post_status' => $input['status'] ?? 'draft',
                'post_excerpt' => sanitize_text_field($input['excerpt'] ?? ''),
                'post_type' => 'post'
            ];
            
            $post_id = wp_insert_post($post_data);
            
            if (is_wp_error($post_id)) {
                return [
                    'success' => false,
                    'message' => $post_id->get_error_message()
                ];
            }
            
            // Add categories if provided
            if (isset($input['categories']) && !empty($input['categories'])) {
                wp_set_post_categories($post_id, $input['categories']);
            }
            
            // Add tags if provided
            if (isset($input['tags']) && !empty($input['tags'])) {
                wp_set_post_tags($post_id, $input['tags']);
            }
            
            return [
                'success' => true,
                'post_id' => $post_id,
                'message' => 'Post created successfully',
                'edit_link' => admin_url('post.php?post=' . $post_id . '&action=edit'),
                'view_link' => get_permalink($post_id)
            ];
        },
        'permission_callback' => function() {
            return current_user_can('publish_posts');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 4. Create a page
    wp_register_ability('content/create-page', [
        'label' => 'Create Page',
        'description' => 'Create a new page',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'title' => [
                    'type' => 'string',
                    'description' => 'Page title',
                ],
                'content' => [
                    'type' => 'string',
                    'description' => 'Page content (HTML supported)',
                ],
                'status' => [
                    'type' => 'string',
                    'description' => 'Page status',
                    'enum' => ['publish', 'draft', 'private'],
                    'default' => 'draft'
                ],
                'parent' => [
                    'type' => 'integer',
                    'description' => 'Parent page ID'
                ]
            ],
            'required' => ['title', 'content']
        ],
        'execute_callback' => function($input) {
            $page_data = [
                'post_title' => sanitize_text_field($input['title']),
                'post_content' => wp_kses_post($input['content']),
                'post_status' => $input['status'] ?? 'draft',
                'post_type' => 'page'
            ];
            
            if (isset($input['parent'])) {
                $page_data['post_parent'] = $input['parent'];
            }
            
            $page_id = wp_insert_post($page_data);
            
            if (is_wp_error($page_id)) {
                return [
                    'success' => false,
                    'message' => $page_id->get_error_message()
                ];
            }
            
            return [
                'success' => true,
                'page_id' => $page_id,
                'message' => 'Page created successfully',
                'edit_link' => admin_url('post.php?post=' . $page_id . '&action=edit'),
                'view_link' => get_permalink($page_id)
            ];
        },
        'permission_callback' => function() {
            return current_user_can('publish_pages');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 5. Update post
    wp_register_ability('content/update-post', [
        'label' => 'Update Post',
        'description' => 'Update an existing post',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'post_id' => [
                    'type' => 'integer',
                    'description' => 'ID of the post to update',
                ],
                'title' => [
                    'type' => 'string',
                    'description' => 'New title'
                ],
                'content' => [
                    'type' => 'string',
                    'description' => 'New content'
                ],
                'status' => [
                    'type' => 'string',
                    'enum' => ['publish', 'draft', 'private', 'pending']
                ],
                'excerpt' => [
                    'type' => 'string',
                    'description' => 'New excerpt'
                ]
            ],
            'required' => ['post_id']
        ],
        'execute_callback' => function($input) {
            $post_data = ['ID' => $input['post_id']];
            
            if (isset($input['title'])) {
                $post_data['post_title'] = sanitize_text_field($input['title']);
            }
            if (isset($input['content'])) {
                $post_data['post_content'] = wp_kses_post($input['content']);
            }
            if (isset($input['status'])) {
                $post_data['post_status'] = $input['status'];
            }
            if (isset($input['excerpt'])) {
                $post_data['post_excerpt'] = sanitize_text_field($input['excerpt']);
            }
            
            $result = wp_update_post($post_data);
            
            if (is_wp_error($result)) {
                return [
                    'success' => false,
                    'message' => $result->get_error_message()
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Post updated successfully',
                'post_id' => $result
            ];
        },
        'permission_callback' => function() {
            return current_user_can('edit_posts');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 6. Delete post
    wp_register_ability('content/delete-post', [
        'label' => 'Delete Post',
        'description' => 'Delete a post or page',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'post_id' => [
                    'type' => 'integer',
                    'description' => 'ID of the post to delete',
                ],
                'force' => [
                    'type' => 'boolean',
                    'description' => 'Skip trash and permanently delete',
                    'default' => false
                ]
            ],
            'required' => ['post_id']
        ],
        'execute_callback' => function($input) {
            $result = wp_delete_post($input['post_id'], $input['force'] ?? false);
            
            if (!$result) {
                return [
                    'success' => false,
                    'message' => 'Failed to delete post'
                ];
            }
            
            return [
                'success' => true,
                'message' => $input['force'] ? 'Post permanently deleted' : 'Post moved to trash'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('delete_posts');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 7. Get Post by ID with Full Details
    wp_register_ability('content/get-post', [
        'label' => 'Get Post Details',
        'description' => 'Get complete details of a specific post including metadata, categories, and tags',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'post_id' => [
                    'type' => 'integer',
                    'description' => 'ID of the post to retrieve'
                ]
            ],
            'required' => ['post_id']
        ],
        'execute_callback' => function($input) {
            $post = get_post($input['post_id']);
            
            if (!$post) {
                return new WP_Error('post_not_found', 'Post not found');
            }
            
            $categories = wp_get_post_categories($post->ID, ['fields' => 'all']);
            $tags = wp_get_post_tags($post->ID, ['fields' => 'all']);
            $thumbnail_id = get_post_thumbnail_id($post->ID);
            
            return [
                'ID' => $post->ID,
                'title' => $post->post_title,
                'content' => $post->post_content,
                'excerpt' => $post->post_excerpt,
                'status' => $post->post_status,
                'date' => $post->post_date,
                'modified' => $post->post_modified,
                'author' => [
                    'id' => $post->post_author,
                    'name' => get_the_author_meta('display_name', $post->post_author)
                ],
                'permalink' => get_permalink($post->ID),
                'categories' => array_map(function($cat) {
                    return ['id' => $cat->term_id, 'name' => $cat->name, 'slug' => $cat->slug];
                }, $categories),
                'tags' => array_map(function($tag) {
                    return ['id' => $tag->term_id, 'name' => $tag->name, 'slug' => $tag->slug];
                }, $tags),
                'featured_image' => $thumbnail_id ? wp_get_attachment_url($thumbnail_id) : null,
                'custom_fields' => get_post_meta($post->ID)
            ];
        },
        'permission_callback' => function() {
            return is_user_logged_in();
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 8. Search Content
    wp_register_ability('content/search', [
        'label' => 'Search Content',
        'description' => 'Search posts and pages by keyword',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'query' => [
                    'type' => 'string',
                    'description' => 'Search query'
                ],
                'post_type' => [
                    'type' => 'string',
                    'enum' => ['post', 'page', 'any'],
                    'default' => 'any'
                ],
                'limit' => [
                    'type' => 'integer',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 50
                ]
            ],
            'required' => ['query']
        ],
        'execute_callback' => function($input) {
            $args = [
                's' => $input['query'],
                'post_type' => $input['post_type'] ?? 'any',
                'posts_per_page' => $input['limit'] ?? 10,
                'post_status' => 'publish'
            ];
            
            $query = new WP_Query($args);
            $results = [];
            
            if ($query->have_posts()) {
                while ($query->have_posts()) {
                    $query->the_post();
                    $results[] = [
                        'ID' => get_the_ID(),
                        'title' => get_the_title(),
                        'excerpt' => get_the_excerpt(),
                        'permalink' => get_permalink(),
                        'date' => get_the_date('Y-m-d H:i:s'),
                        'type' => get_post_type()
                    ];
                }
                wp_reset_postdata();
            }
            
            return [
                'found' => $query->found_posts,
                'results' => $results
            ];
        },
        'permission_callback' => function() {
            return is_user_logged_in();
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 9. List Custom Post Types
    wp_register_ability('content/list-post-types', [
        'label' => 'List Post Types',
        'description' => 'Get all registered post types',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'public_only' => [
                    'type' => 'boolean',
                    'default' => true,
                    'description' => 'Only show public post types'
                ]
            ]
        ],
        'execute_callback' => function($input) {
            $args = $input['public_only'] ?? true ? ['public' => true] : [];
            $post_types = get_post_types($args, 'objects');
            $result = [];
            
            foreach ($post_types as $post_type) {
                $result[] = [
                    'name' => $post_type->name,
                    'label' => $post_type->label,
                    'description' => $post_type->description,
                    'hierarchical' => $post_type->hierarchical,
                    'public' => $post_type->public,
                    'rest_base' => $post_type->rest_base
                ];
            }
            
            return $result;
        },
        'permission_callback' => function() {
            return is_user_logged_in();
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 10. Bulk Publish Drafts
    wp_register_ability('content/bulk-publish-drafts', [
        'label' => 'Bulk Publish Drafts',
        'description' => 'Publish multiple draft posts at once',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'post_ids' => [
                    'type' => 'array',
                    'items' => ['type' => 'integer'],
                    'description' => 'Array of post IDs to publish'
                ]
            ],
            'required' => ['post_ids']
        ],
        'execute_callback' => function($input) {
            $published = [];
            $failed = [];
            
            foreach ($input['post_ids'] as $post_id) {
                $result = wp_update_post([
                    'ID' => $post_id,
                    'post_status' => 'publish'
                ]);
                
                if (is_wp_error($result) || $result === 0) {
                    $failed[] = $post_id;
                } else {
                    $published[] = $post_id;
                }
            }
            
            return [
                'success' => count($published) > 0,
                'published_count' => count($published),
                'failed_count' => count($failed),
                'published_ids' => $published,
                'failed_ids' => $failed
            ];
        },
        'permission_callback' => function() {
            return current_user_can('publish_posts');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 11. Get Post Revisions ⭐ NEW
    wp_register_ability('content/get-revisions', [
        'label' => 'Get Post Revisions',
        'description' => 'Get revision history for a post',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'post_id' => [
                    'type' => 'integer',
                    'description' => 'Post ID'
                ]
            ],
            'required' => ['post_id']
        ],
        'execute_callback' => function($input) {
            $revisions = wp_get_post_revisions($input['post_id']);
            $result = [];
            
            foreach ($revisions as $revision) {
                $result[] = [
                    'id' => $revision->ID,
                    'date' => $revision->post_date,
                    'author' => [
                        'id' => $revision->post_author,
                        'name' => get_the_author_meta('display_name', $revision->post_author)
                    ],
                    'title' => $revision->post_title,
                    'excerpt' => wp_trim_words($revision->post_content, 20)
                ];
            }
            
            return [
                'post_id' => $input['post_id'],
                'revision_count' => count($result),
                'revisions' => $result
            ];
        },
        'permission_callback' => function() {
            return current_user_can('edit_posts');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 12. Restore Post Revision ⭐ NEW
    wp_register_ability('content/restore-revision', [
        'label' => 'Restore Post Revision',
        'description' => 'Restore a post to a previous revision',
        'category' => 'content',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'revision_id' => [
                    'type' => 'integer',
                    'description' => 'Revision ID to restore'
                ]
            ],
            'required' => ['revision_id']
        ],
        'execute_callback' => function($input) {
            $result = wp_restore_post_revision($input['revision_id']);
            
            if (!$result) {
                return [
                    'success' => false,
                    'message' => 'Failed to restore revision'
                ];
            }
            
            return [
                'success' => true,
                'post_id' => $result,
                'message' => 'Revision restored successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('edit_posts');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // ============================================================================
    // TAXONOMY OPERATIONS (10 abilities - 4 original + 6 NEW)
    // ============================================================================
    
    // 13. List Categories
    wp_register_ability('taxonomy/list-categories', [
        'label' => 'List Categories',
        'description' => 'Get all categories with post counts',
        'category' => 'taxonomy',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'hide_empty' => [
                    'type' => 'boolean',
                    'default' => false,
                    'description' => 'Hide categories with no posts'
                ]
            ]
        ],
        'execute_callback' => function($input) {
            $categories = get_categories([
                'hide_empty' => $input['hide_empty'] ?? false
            ]);
            
            return array_map(function($cat) {
                return [
                    'id' => $cat->term_id,
                    'name' => $cat->name,
                    'slug' => $cat->slug,
                    'description' => $cat->description,
                    'count' => $cat->count,
                    'parent' => $cat->parent
                ];
            }, $categories);
        },
        'permission_callback' => function() {
            return is_user_logged_in();
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 14. List Tags
    wp_register_ability('taxonomy/list-tags', [
        'label' => 'List Tags',
        'description' => 'Get all tags with post counts',
        'category' => 'taxonomy',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'hide_empty' => [
                    'type' => 'boolean',
                    'default' => false
                ]
            ]
        ],
        'execute_callback' => function($input) {
            $tags = get_tags([
                'hide_empty' => $input['hide_empty'] ?? false
            ]);
            
            return array_map(function($tag) {
                return [
                    'id' => $tag->term_id,
                    'name' => $tag->name,
                    'slug' => $tag->slug,
                    'description' => $tag->description,
                    'count' => $tag->count
                ];
            }, $tags);
        },
        'permission_callback' => function() {
            return is_user_logged_in();
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 15. Create Category ⭐ NEW
    wp_register_ability('taxonomy/create-category', [
        'label' => 'Create Category',
        'description' => 'Create a new category',
        'category' => 'taxonomy',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'name' => [
                    'type' => 'string',
                    'description' => 'Category name'
                ],
                'slug' => [
                    'type' => 'string',
                    'description' => 'Category slug (optional)'
                ],
                'description' => [
                    'type' => 'string',
                    'description' => 'Category description'
                ],
                'parent' => [
                    'type' => 'integer',
                    'description' => 'Parent category ID'
                ]
            ],
            'required' => ['name']
        ],
        'execute_callback' => function($input) {
            $args = [
                'description' => $input['description'] ?? '',
                'parent' => $input['parent'] ?? 0
            ];
            
            if (isset($input['slug'])) {
                $args['slug'] = $input['slug'];
            }
            
            $result = wp_insert_term($input['name'], 'category', $args);
            
            if (is_wp_error($result)) {
                return [
                    'success' => false,
                    'message' => $result->get_error_message()
                ];
            }
            
            return [
                'success' => true,
                'category_id' => $result['term_id'],
                'message' => 'Category created successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('manage_categories');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 16. Update Category ⭐ NEW
    wp_register_ability('taxonomy/update-category', [
        'label' => 'Update Category',
        'description' => 'Update an existing category',
        'category' => 'taxonomy',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'category_id' => [
                    'type' => 'integer',
                    'description' => 'Category ID'
                ],
                'name' => [
                    'type' => 'string',
                    'description' => 'New category name'
                ],
                'slug' => [
                    'type' => 'string',
                    'description' => 'New slug'
                ],
                'description' => [
                    'type' => 'string',
                    'description' => 'New description'
                ]
            ],
            'required' => ['category_id']
        ],
        'execute_callback' => function($input) {
            $args = [];
            
            if (isset($input['name'])) {
                $args['name'] = $input['name'];
            }
            if (isset($input['slug'])) {
                $args['slug'] = $input['slug'];
            }
            if (isset($input['description'])) {
                $args['description'] = $input['description'];
            }
            
            $result = wp_update_term($input['category_id'], 'category', $args);
            
            if (is_wp_error($result)) {
                return [
                    'success' => false,
                    'message' => $result->get_error_message()
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Category updated successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('manage_categories');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 17. Delete Category ⭐ NEW
    wp_register_ability('taxonomy/delete-category', [
        'label' => 'Delete Category',
        'description' => 'Delete a category',
        'category' => 'taxonomy',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'category_id' => [
                    'type' => 'integer',
                    'description' => 'Category ID to delete'
                ]
            ],
            'required' => ['category_id']
        ],
        'execute_callback' => function($input) {
            $result = wp_delete_term($input['category_id'], 'category');
            
            if (is_wp_error($result)) {
                return [
                    'success' => false,
                    'message' => $result->get_error_message()
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Category deleted successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('manage_categories');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 18. Create Tag ⭐ NEW
    wp_register_ability('taxonomy/create-tag', [
        'label' => 'Create Tag',
        'description' => 'Create a new tag',
        'category' => 'taxonomy',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'name' => [
                    'type' => 'string',
                    'description' => 'Tag name'
                ],
                'slug' => [
                    'type' => 'string',
                    'description' => 'Tag slug (optional)'
                ],
                'description' => [
                    'type' => 'string',
                    'description' => 'Tag description'
                ]
            ],
            'required' => ['name']
        ],
        'execute_callback' => function($input) {
            $args = [
                'description' => $input['description'] ?? ''
            ];
            
            if (isset($input['slug'])) {
                $args['slug'] = $input['slug'];
            }
            
            $result = wp_insert_term($input['name'], 'post_tag', $args);
            
            if (is_wp_error($result)) {
                return [
                    'success' => false,
                    'message' => $result->get_error_message()
                ];
            }
            
            return [
                'success' => true,
                'tag_id' => $result['term_id'],
                'message' => 'Tag created successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('manage_categories');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 19. Update Tag ⭐ NEW
    wp_register_ability('taxonomy/update-tag', [
        'label' => 'Update Tag',
        'description' => 'Update an existing tag',
        'category' => 'taxonomy',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'tag_id' => [
                    'type' => 'integer',
                    'description' => 'Tag ID'
                ],
                'name' => [
                    'type' => 'string',
                    'description' => 'New tag name'
                ],
                'slug' => [
                    'type' => 'string',
                    'description' => 'New slug'
                ],
                'description' => [
                    'type' => 'string',
                    'description' => 'New description'
                ]
            ],
            'required' => ['tag_id']
        ],
        'execute_callback' => function($input) {
            $args = [];
            
            if (isset($input['name'])) {
                $args['name'] = $input['name'];
            }
            if (isset($input['slug'])) {
                $args['slug'] = $input['slug'];
            }
            if (isset($input['description'])) {
                $args['description'] = $input['description'];
            }
            
            $result = wp_update_term($input['tag_id'], 'post_tag', $args);
            
            if (is_wp_error($result)) {
                return [
                    'success' => false,
                    'message' => $result->get_error_message()
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Tag updated successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('manage_categories');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 20. Delete Tag ⭐ NEW
    wp_register_ability('taxonomy/delete-tag', [
        'label' => 'Delete Tag',
        'description' => 'Delete a tag',
        'category' => 'taxonomy',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'tag_id' => [
                    'type' => 'integer',
                    'description' => 'Tag ID to delete'
                ]
            ],
            'required' => ['tag_id']
        ],
        'execute_callback' => function($input) {
            $result = wp_delete_term($input['tag_id'], 'post_tag');
            
            if (is_wp_error($result)) {
                return [
                    'success' => false,
                    'message' => $result->get_error_message()
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Tag deleted successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('manage_categories');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 21. Add Category to Post
    wp_register_ability('taxonomy/add-category-to-post', [
        'label' => 'Add Category to Post',
        'description' => 'Assign a category to a post',
        'category' => 'taxonomy',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'post_id' => [
                    'type' => 'integer',
                    'description' => 'Post ID'
                ],
                'category_id' => [
                    'type' => 'integer',
                    'description' => 'Category ID'
                ]
            ],
            'required' => ['post_id', 'category_id']
        ],
        'execute_callback' => function($input) {
            $result = wp_set_post_categories(
                $input['post_id'], 
                [$input['category_id']], 
                true // Append, don't replace
            );
            
            if (is_wp_error($result)) {
                return [
                    'success' => false,
                    'message' => $result->get_error_message()
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Category added to post'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('edit_posts');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 22. Add Tags to Post
    wp_register_ability('taxonomy/add-tags-to-post', [
        'label' => 'Add Tags to Post',
        'description' => 'Add one or more tags to a post',
        'category' => 'taxonomy',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'post_id' => [
                    'type' => 'integer',
                    'description' => 'Post ID'
                ],
                'tags' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                    'description' => 'Array of tag names'
                ]
            ],
            'required' => ['post_id', 'tags']
        ],
        'execute_callback' => function($input) {
            $result = wp_set_post_tags(
                $input['post_id'], 
                $input['tags'], 
                true // Append
            );
            
            if (is_wp_error($result)) {
                return [
                    'success' => false,
                    'message' => $result->get_error_message()
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Tags added to post',
                'tag_ids' => $result
            ];
        },
        'permission_callback' => function() {
            return current_user_can('edit_posts');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // ============================================================================
    // MEDIA LIBRARY (7 abilities - 3 original + 4 NEW)
    // ============================================================================
    
    // 23. Upload Media
    wp_register_ability('media/upload', [
        'label' => 'Upload Media',
        'description' => 'Upload an image or file from URL',
        'category' => 'media',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'url' => [
                    'type' => 'string',
                    'description' => 'URL of the file to upload',
                    'format' => 'uri'
                ],
                'title' => [
                    'type' => 'string',
                    'description' => 'Media title'
                ],
                'alt_text' => [
                    'type' => 'string',
                    'description' => 'Alt text for images'
                ],
                'caption' => [
                    'type' => 'string',
                    'description' => 'Media caption'
                ],
                'description' => [
                    'type' => 'string',
                    'description' => 'Media description'
                ]
            ],
            'required' => ['url']
        ],
        'execute_callback' => function($input) {
            require_once(ABSPATH . 'wp-admin/includes/media.php');
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            
            $tmp = download_url($input['url']);
            
            if (is_wp_error($tmp)) {
                return [
                    'success' => false,
                    'message' => $tmp->get_error_message()
                ];
            }
            
            $file_array = [
                'name' => basename($input['url']),
                'tmp_name' => $tmp
            ];
            
            $id = media_handle_sideload($file_array, 0, $input['title'] ?? '');
            
            if (is_wp_error($id)) {
                @unlink($tmp);
                return [
                    'success' => false,
                    'message' => $id->get_error_message()
                ];
            }
            
            // Set additional metadata
            if (isset($input['alt_text'])) {
                update_post_meta($id, '_wp_attachment_image_alt', sanitize_text_field($input['alt_text']));
            }
            if (isset($input['caption'])) {
                wp_update_post(['ID' => $id, 'post_excerpt' => sanitize_text_field($input['caption'])]);
            }
            if (isset($input['description'])) {
                wp_update_post(['ID' => $id, 'post_content' => wp_kses_post($input['description'])]);
            }
            
            return [
                'success' => true,
                'media_id' => $id,
                'url' => wp_get_attachment_url($id),
                'message' => 'Media uploaded successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('upload_files');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 24. List Media
    wp_register_ability('media/list', [
        'label' => 'List Media',
        'description' => 'Get list of media items in library',
        'category' => 'media',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'mime_type' => [
                    'type' => 'string',
                    'enum' => ['image', 'video', 'audio', 'application', 'any'],
                    'default' => 'any'
                ],
                'limit' => [
                    'type' => 'integer',
                    'default' => 20,
                    'minimum' => 1,
                    'maximum' => 100
                ]
            ]
        ],
        'execute_callback' => function($input) {
            $args = [
                'post_type' => 'attachment',
                'post_status' => 'inherit',
                'posts_per_page' => $input['limit'] ?? 20,
                'orderby' => 'date',
                'order' => 'DESC'
            ];
            
            if (isset($input['mime_type']) && $input['mime_type'] !== 'any') {
                $args['post_mime_type'] = $input['mime_type'];
            }
            
            $attachments = get_posts($args);
            $result = [];
            
            foreach ($attachments as $attachment) {
                $file_path = get_attached_file($attachment->ID);
                $result[] = [
                    'ID' => $attachment->ID,
                    'title' => $attachment->post_title,
                    'filename' => basename($file_path),
                    'url' => wp_get_attachment_url($attachment->ID),
                    'mime_type' => $attachment->post_mime_type,
                    'date' => $attachment->post_date,
                    'file_size' => file_exists($file_path) ? size_format(filesize($file_path)) : 'N/A',
                    'alt_text' => get_post_meta($attachment->ID, '_wp_attachment_image_alt', true)
                ];
            }
            
            return $result;
        },
        'permission_callback' => function() {
            return current_user_can('upload_files');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 25. Set Featured Image
    wp_register_ability('media/set-featured-image', [
        'label' => 'Set Featured Image',
        'description' => 'Set the featured image for a post',
        'category' => 'media',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'post_id' => [
                    'type' => 'integer',
                    'description' => 'Post ID'
                ],
                'attachment_id' => [
                    'type' => 'integer',
                    'description' => 'Attachment/Media ID'
                ]
            ],
            'required' => ['post_id', 'attachment_id']
        ],
        'execute_callback' => function($input) {
            $result = set_post_thumbnail($input['post_id'], $input['attachment_id']);
            
            return [
                'success' => $result,
                'message' => $result ? 'Featured image set' : 'Failed to set featured image'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('edit_posts');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 26. Get Media Item ⭐ NEW
    wp_register_ability('media/get-item', [
        'label' => 'Get Media Item',
        'description' => 'Get detailed information about a specific media item',
        'category' => 'media',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'media_id' => [
                    'type' => 'integer',
                    'description' => 'Media/Attachment ID'
                ]
            ],
            'required' => ['media_id']
        ],
        'execute_callback' => function($input) {
            $attachment = get_post($input['media_id']);
            
            if (!$attachment || $attachment->post_type !== 'attachment') {
                return new WP_Error('media_not_found', 'Media item not found');
            }
            
            $metadata = wp_get_attachment_metadata($input['media_id']);
            $file_path = get_attached_file($input['media_id']);
            
            return [
                'ID' => $attachment->ID,
                'title' => $attachment->post_title,
                'caption' => $attachment->post_excerpt,
                'description' => $attachment->post_content,
                'alt_text' => get_post_meta($attachment->ID, '_wp_attachment_image_alt', true),
                'url' => wp_get_attachment_url($attachment->ID),
                'filename' => basename($file_path),
                'mime_type' => $attachment->post_mime_type,
                'file_size' => file_exists($file_path) ? size_format(filesize($file_path)) : 'N/A',
                'date' => $attachment->post_date,
                'author' => [
                    'id' => $attachment->post_author,
                    'name' => get_the_author_meta('display_name', $attachment->post_author)
                ],
                'metadata' => $metadata
            ];
        },
        'permission_callback' => function() {
            return current_user_can('upload_files');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 27. Update Media ⭐ NEW
    wp_register_ability('media/update', [
        'label' => 'Update Media',
        'description' => 'Update media item metadata',
        'category' => 'media',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'media_id' => [
                    'type' => 'integer',
                    'description' => 'Media ID'
                ],
                'title' => [
                    'type' => 'string',
                    'description' => 'New title'
                ],
                'alt_text' => [
                    'type' => 'string',
                    'description' => 'New alt text'
                ],
                'caption' => [
                    'type' => 'string',
                    'description' => 'New caption'
                ],
                'description' => [
                    'type' => 'string',
                    'description' => 'New description'
                ]
            ],
            'required' => ['media_id']
        ],
        'execute_callback' => function($input) {
            $update_data = ['ID' => $input['media_id']];
            
            if (isset($input['title'])) {
                $update_data['post_title'] = sanitize_text_field($input['title']);
            }
            if (isset($input['caption'])) {
                $update_data['post_excerpt'] = sanitize_text_field($input['caption']);
            }
            if (isset($input['description'])) {
                $update_data['post_content'] = wp_kses_post($input['description']);
            }
            
            $result = wp_update_post($update_data);
            
            if (isset($input['alt_text'])) {
                update_post_meta($input['media_id'], '_wp_attachment_image_alt', sanitize_text_field($input['alt_text']));
            }
            
            if (is_wp_error($result)) {
                return [
                    'success' => false,
                    'message' => $result->get_error_message()
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Media updated successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('upload_files');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 28. Delete Media ⭐ NEW
    wp_register_ability('media/delete', [
        'label' => 'Delete Media',
        'description' => 'Delete a media item from library',
        'category' => 'media',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'media_id' => [
                    'type' => 'integer',
                    'description' => 'Media ID to delete'
                ],
                'force' => [
                    'type' => 'boolean',
                    'description' => 'Force permanent deletion',
                    'default' => true
                ]
            ],
            'required' => ['media_id']
        ],
        'execute_callback' => function($input) {
            $result = wp_delete_attachment($input['media_id'], $input['force'] ?? true);
            
            if (!$result) {
                return [
                    'success' => false,
                    'message' => 'Failed to delete media'
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Media deleted successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('delete_posts');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 29. Bulk Update Alt Text ⭐ NEW
    wp_register_ability('media/bulk-update-alt-text', [
        'label' => 'Bulk Update Alt Text',
        'description' => 'Update alt text for multiple images (SEO optimization)',
        'category' => 'media',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'updates' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'properties' => [
                            'media_id' => ['type' => 'integer'],
                            'alt_text' => ['type' => 'string']
                        ],
                        'required' => ['media_id', 'alt_text']
                    ],
                    'description' => 'Array of media IDs and their new alt text'
                ]
            ],
            'required' => ['updates']
        ],
        'execute_callback' => function($input) {
            $updated = [];
            $failed = [];
            
            foreach ($input['updates'] as $update) {
                $result = update_post_meta(
                    $update['media_id'], 
                    '_wp_attachment_image_alt', 
                    sanitize_text_field($update['alt_text'])
                );
                
                if ($result !== false) {
                    $updated[] = $update['media_id'];
                } else {
                    $failed[] = $update['media_id'];
                }
            }
            
            return [
                'success' => count($updated) > 0,
                'updated_count' => count($updated),
                'failed_count' => count($failed),
                'updated_ids' => $updated,
                'failed_ids' => $failed
            ];
        },
        'permission_callback' => function() {
            return current_user_can('upload_files');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // ============================================================================
    // COMMENTS MANAGEMENT (5 abilities - 1 original + 4 NEW)
    // ============================================================================
    
    // 30. List Recent Comments
    wp_register_ability('comments/list-recent', [
        'label' => 'List Recent Comments',
        'description' => 'Get recent comments with filtering',
        'category' => 'comments',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'limit' => [
                    'type' => 'integer',
                    'default' => 10,
                    'minimum' => 1,
                    'maximum' => 100
                ],
                'status' => [
                    'type' => 'string',
                    'enum' => ['approve', 'hold', 'spam', 'trash', 'all'],
                    'default' => 'approve'
                ],
                'post_id' => [
                    'type' => 'integer',
                    'description' => 'Filter by post ID'
                ]
            ]
        ],
        'execute_callback' => function($input) {
            $args = [
                'number' => $input['limit'] ?? 10,
                'status' => $input['status'] ?? 'approve'
            ];
            
            if (isset($input['post_id'])) {
                $args['post_id'] = $input['post_id'];
            }
            
            $comments = get_comments($args);
            $result = [];
            
            foreach ($comments as $comment) {
                $result[] = [
                    'comment_ID' => $comment->comment_ID,
                    'post_ID' => $comment->comment_post_ID,
                    'author' => $comment->comment_author,
                    'email' => $comment->comment_author_email,
                    'content' => $comment->comment_content,
                    'date' => $comment->comment_date,
                    'approved' => $comment->comment_approved,
                    'type' => $comment->comment_type
                ];
            }
            
            return $result;
        },
        'permission_callback' => function() {
            return current_user_can('moderate_comments');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 31. Create Comment ⭐ NEW
    wp_register_ability('comments/create', [
        'label' => 'Create Comment',
        'description' => 'Add a new comment to a post',
        'category' => 'comments',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'post_id' => [
                    'type' => 'integer',
                    'description' => 'Post ID'
                ],
                'content' => [
                    'type' => 'string',
                    'description' => 'Comment content'
                ],
                'author' => [
                    'type' => 'string',
                    'description' => 'Comment author name'
                ],
                'author_email' => [
                    'type' => 'string',
                    'description' => 'Author email',
                    'format' => 'email'
                ],
                'author_url' => [
                    'type' => 'string',
                    'description' => 'Author website'
                ],
                'parent' => [
                    'type' => 'integer',
                    'description' => 'Parent comment ID for replies'
                ]
            ],
            'required' => ['post_id', 'content']
        ],
        'execute_callback' => function($input) {
            $comment_data = [
                'comment_post_ID' => $input['post_id'],
                'comment_content' => wp_kses_post($input['content']),
                'comment_author' => sanitize_text_field($input['author'] ?? ''),
                'comment_author_email' => sanitize_email($input['author_email'] ?? ''),
                'comment_author_url' => esc_url_raw($input['author_url'] ?? ''),
                'comment_parent' => $input['parent'] ?? 0,
                'comment_approved' => 1
            ];
            
            $comment_id = wp_insert_comment($comment_data);
            
            if (!$comment_id) {
                return [
                    'success' => false,
                    'message' => 'Failed to create comment'
                ];
            }
            
            return [
                'success' => true,
                'comment_id' => $comment_id,
                'message' => 'Comment created successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('moderate_comments');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 32. Update Comment ⭐ NEW
    wp_register_ability('comments/update', [
        'label' => 'Update Comment',
        'description' => 'Update an existing comment',
        'category' => 'comments',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'comment_id' => [
                    'type' => 'integer',
                    'description' => 'Comment ID'
                ],
                'content' => [
                    'type' => 'string',
                    'description' => 'New comment content'
                ],
                'author' => [
                    'type' => 'string',
                    'description' => 'New author name'
                ],
                'author_email' => [
                    'type' => 'string',
                    'description' => 'New author email'
                ]
            ],
            'required' => ['comment_id']
        ],
        'execute_callback' => function($input) {
            $comment_data = ['comment_ID' => $input['comment_id']];
            
            if (isset($input['content'])) {
                $comment_data['comment_content'] = wp_kses_post($input['content']);
            }
            if (isset($input['author'])) {
                $comment_data['comment_author'] = sanitize_text_field($input['author']);
            }
            if (isset($input['author_email'])) {
                $comment_data['comment_author_email'] = sanitize_email($input['author_email']);
            }
            
            $result = wp_update_comment($comment_data);
            
            if ($result === 0) {
                return [
                    'success' => false,
                    'message' => 'Failed to update comment'
                ];
            }
            
            return [
                'success' => true,
                'message' => 'Comment updated successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('moderate_comments');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 33. Delete Comment ⭐ NEW
    wp_register_ability('comments/delete', [
        'label' => 'Delete Comment',
        'description' => 'Delete a comment',
        'category' => 'comments',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'comment_id' => [
                    'type' => 'integer',
                    'description' => 'Comment ID'
                ],
                'force' => [
                    'type' => 'boolean',
                    'description' => 'Permanently delete (skip trash)',
                    'default' => false
                ]
            ],
            'required' => ['comment_id']
        ],
        'execute_callback' => function($input) {
            $result = wp_delete_comment($input['comment_id'], $input['force'] ?? false);
            
            if (!$result) {
                return [
                    'success' => false,
                    'message' => 'Failed to delete comment'
                ];
            }
            
            return [
                'success' => true,
                'message' => $input['force'] ? 'Comment permanently deleted' : 'Comment moved to trash'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('moderate_comments');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 34. Moderate Comment ⭐ NEW
    wp_register_ability('comments/moderate', [
        'label' => 'Moderate Comment',
        'description' => 'Approve, spam, or trash a comment',
        'category' => 'comments',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'comment_id' => [
                    'type' => 'integer',
                    'description' => 'Comment ID'
                ],
                'action' => [
                    'type' => 'string',
                    'enum' => ['approve', 'unapprove', 'spam', 'unspam', 'trash', 'untrash'],
                    'description' => 'Moderation action'
                ]
            ],
            'required' => ['comment_id', 'action']
        ],
        'execute_callback' => function($input) {
            $comment_id = $input['comment_id'];
            $action = $input['action'];
            
            switch ($action) {
                case 'approve':
                    $result = wp_set_comment_status($comment_id, 'approve');
                    break;
                case 'unapprove':
                    $result = wp_set_comment_status($comment_id, 'hold');
                    break;
                case 'spam':
                    $result = wp_spam_comment($comment_id);
                    break;
                case 'unspam':
                    $result = wp_unspam_comment($comment_id);
                    break;
                case 'trash':
                    $result = wp_trash_comment($comment_id);
                    break;
                case 'untrash':
                    $result = wp_untrash_comment($comment_id);
                    break;
                default:
                    return [
                        'success' => false,
                        'message' => 'Invalid action'
                    ];
            }
            
            if (!$result) {
                return [
                    'success' => false,
                    'message' => 'Moderation action failed'
                ];
            }
            
            return [
                'success' => true,
                'message' => ucfirst($action) . ' action completed successfully'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('moderate_comments');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // ============================================================================
    // SITE HEALTH & DIAGNOSTICS (3 abilities - ALL NEW)
    // ============================================================================
    
    // 35. Site Health Check ⭐ NEW
    wp_register_ability('site/health-check', [
        'label' => 'Site Health Check',
        'description' => 'Run comprehensive site health diagnostics',
        'category' => 'site',
        'input_schema' => [
            'type' => 'object',
            'properties' => []
        ],
        'execute_callback' => function($input) {
            if (!class_exists('WP_Site_Health')) {
                require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';
            }
            
            $health = new WP_Site_Health();
            $tests = $health->get_tests();
            $results = [];
            
            // Run direct tests
            foreach ($tests['direct'] as $test_name => $test) {
                if (is_callable($test['test'])) {
                    $result = call_user_func($test['test']);
                    $results[$test_name] = [
                        'label' => $result['label'] ?? $test_name,
                        'status' => $result['status'] ?? 'unknown',
                        'description' => $result['description'] ?? ''
                    ];
                }
            }
            
            return [
                'status' => 'completed',
                'test_count' => count($results),
                'tests' => $results
            ];
        },
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 36. Test HTTPS Status ⭐ NEW
    wp_register_ability('site/test-https', [
        'label' => 'Test HTTPS',
        'description' => 'Validate SSL/HTTPS configuration',
        'category' => 'site',
        'input_schema' => [
            'type' => 'object',
            'properties' => []
        ],
        'execute_callback' => function($input) {
            $site_url = get_site_url();
            $is_https = (parse_url($site_url, PHP_URL_SCHEME) === 'https');
            $is_ssl = is_ssl();
            
            $issues = [];
            if (!$is_https) {
                $issues[] = 'Site URL is not using HTTPS';
            }
            if (!$is_ssl && $is_https) {
                $issues[] = 'HTTPS configured but SSL not detected in current request';
            }
            
            return [
                'https_enabled' => $is_https,
                'ssl_detected' => $is_ssl,
                'site_url' => $site_url,
                'status' => empty($issues) ? 'pass' : 'warning',
                'issues' => $issues
            ];
        },
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 37. Get Directory Sizes ⭐ NEW
    wp_register_ability('site/directory-sizes', [
        'label' => 'Get Directory Sizes',
        'description' => 'Get storage usage for WordPress directories',
        'category' => 'site',
        'input_schema' => [
            'type' => 'object',
            'properties' => []
        ],
        'execute_callback' => function($input) {
            if (!class_exists('WP_Site_Health')) {
                require_once ABSPATH . 'wp-admin/includes/class-wp-site-health.php';
            }
            
            $health = new WP_Site_Health();
            $sizes = $health->get_directory_sizes();
            
            $result = [];
            foreach ($sizes as $name => $size) {
                $result[$name] = [
                    'size' => $size['size'] ?? 0,
                    'formatted' => size_format($size['size'] ?? 0, 2)
                ];
            }
            
            return $result;
        },
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // ============================================================================
    // REMAINING ABILITIES FROM V2.0 (11 abilities)
    // ============================================================================
    
    // 38-48: Site Info, Users, Menus, Theme, Options (from v2.0)
    // [Keeping the same code as v2.0 for these 11 abilities]
    
    // 38. Get site information
    wp_register_ability('site/get-info', [
        'label' => 'Get Site Info',
        'description' => 'Retrieve site information and settings',
        'category' => 'site',
        'input_schema' => [
            'type' => 'object',
            'properties' => []
        ],
        'execute_callback' => function($input) {
            if (!function_exists('get_plugins')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            
            return [
                'site_title' => get_bloginfo('name'),
                'tagline' => get_bloginfo('description'),
                'url' => get_bloginfo('url'),
                'admin_email' => get_bloginfo('admin_email'),
                'language' => get_bloginfo('language'),
                'wordpress_version' => get_bloginfo('version'),
                'template' => get_bloginfo('template'),
                'post_count' => wp_count_posts()->publish,
                'page_count' => wp_count_posts('page')->publish,
                'user_count' => count_users()['total_users'],
                'plugin_count' => count(get_plugins()),
                'active_theme' => wp_get_theme()->get('Name'),
                'charset' => get_bloginfo('charset'),
                'timezone' => wp_timezone_string()
            ];
        },
        'permission_callback' => function() {
            return is_user_logged_in();
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 39. List plugins
    wp_register_ability('site/list-plugins', [
        'label' => 'List Plugins',
        'description' => 'Get list of all installed plugins',
        'category' => 'site',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'status' => [
                    'type' => 'string',
                    'enum' => ['all', 'active', 'inactive'],
                    'default' => 'all'
                ]
            ]
        ],
        'execute_callback' => function($input) {
            if (!function_exists('get_plugins')) {
                require_once ABSPATH . 'wp-admin/includes/plugin.php';
            }
            
            $all_plugins = get_plugins();
            $active_plugins = get_option('active_plugins', []);
            $result = [];
            
            foreach ($all_plugins as $plugin_file => $plugin_data) {
                $is_active = in_array($plugin_file, $active_plugins);
                
                if ($input['status'] === 'active' && !$is_active) continue;
                if ($input['status'] === 'inactive' && $is_active) continue;
                
                $result[] = [
                    'name' => $plugin_data['Name'],
                    'version' => $plugin_data['Version'],
                    'author' => $plugin_data['Author'],
                    'description' => $plugin_data['Description'],
                    'active' => $is_active,
                    'plugin_file' => $plugin_file
                ];
            }
            
            return $result;
        },
        'permission_callback' => function() {
            return current_user_can('activate_plugins');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 40. List Users
    wp_register_ability('users/list', [
        'label' => 'List Users',
        'description' => 'Get list of WordPress users',
        'category' => 'user', // Use the 'user' category registered by WordPress core
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'role' => [
                    'type' => 'string',
                    'enum' => ['administrator', 'editor', 'author', 'contributor', 'subscriber', 'any'],
                    'default' => 'any'
                ],
                'limit' => [
                    'type' => 'integer',
                    'default' => 50,
                    'minimum' => 1,
                    'maximum' => 100
                ]
            ]
        ],
        'execute_callback' => function($input) {
            $args = [
                'number' => $input['limit'] ?? 50
            ];
            
            if (isset($input['role']) && $input['role'] !== 'any') {
                $args['role'] = $input['role'];
            }
            
            $users = get_users($args);
            $result = [];
            
            foreach ($users as $user) {
                $result[] = [
                    'ID' => $user->ID,
                    'username' => $user->user_login,
                    'email' => $user->user_email,
                    'display_name' => $user->display_name,
                    'role' => implode(', ', $user->roles),
                    'registered' => $user->user_registered
                ];
            }
            
            return $result;
        },
        'permission_callback' => function() {
            return current_user_can('list_users');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 41. Get User Info
    wp_register_ability('users/get-info', [
        'label' => 'Get User Info',
        'description' => 'Get detailed information about a specific user',
        'category' => 'user', // Use the 'user' category registered by WordPress core
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'user_id' => [
                    'type' => 'integer',
                    'description' => 'User ID'
                ]
            ],
            'required' => ['user_id']
        ],
        'execute_callback' => function($input) {
            $user = get_userdata($input['user_id']);
            
            if (!$user) {
                return new WP_Error('user_not_found', 'User not found');
            }
            
            return [
                'ID' => $user->ID,
                'username' => $user->user_login,
                'email' => $user->user_email,
                'display_name' => $user->display_name,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'roles' => $user->roles,
                'registered' => $user->user_registered,
                'description' => $user->description,
                'post_count' => count_user_posts($user->ID)
            ];
        },
        'permission_callback' => function() {
            return current_user_can('list_users');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 42. Get Menu Locations
    wp_register_ability('menus/list-locations', [
        'label' => 'List Menu Locations',
        'description' => 'Get all registered menu locations and their assigned menus',
        'category' => 'menus',
        'input_schema' => [
            'type' => 'object',
            'properties' => []
        ],
        'execute_callback' => function($input) {
            $locations = get_registered_nav_menus();
            $menu_locations = get_nav_menu_locations();
            $result = [];
            
            foreach ($locations as $location => $description) {
                $menu_id = isset($menu_locations[$location]) ? $menu_locations[$location] : 0;
                $menu = $menu_id ? wp_get_nav_menu_object($menu_id) : null;
                
                $result[] = [
                    'location' => $location,
                    'description' => $description,
                    'menu_id' => $menu_id,
                    'menu_name' => $menu ? $menu->name : null
                ];
            }
            
            return $result;
        },
        'permission_callback' => function() {
            return current_user_can('edit_theme_options');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 43. Get Menu Items
    wp_register_ability('menus/get-items', [
        'label' => 'Get Menu Items',
        'description' => 'Get all items in a specific menu',
        'category' => 'menus',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'menu_id' => [
                    'type' => 'integer',
                    'description' => 'Menu ID or location name'
                ]
            ],
            'required' => ['menu_id']
        ],
        'execute_callback' => function($input) {
            $menu_items = wp_get_nav_menu_items($input['menu_id']);
            
            if (!$menu_items || is_wp_error($menu_items)) {
                return [];
            }
            
            $result = [];
            foreach ($menu_items as $item) {
                $result[] = [
                    'ID' => $item->ID,
                    'title' => $item->title,
                    'url' => $item->url,
                    'parent' => $item->menu_item_parent,
                    'order' => $item->menu_order,
                    'type' => $item->type,
                    'object' => $item->object,
                    'object_id' => $item->object_id
                ];
            }
            
            return $result;
        },
        'permission_callback' => function() {
            return current_user_can('edit_theme_options');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 44. Get Theme Info
    wp_register_ability('theme/get-info', [
        'label' => 'Get Theme Info',
        'description' => 'Get information about the active theme',
        'category' => 'theme',
        'input_schema' => [
            'type' => 'object',
            'properties' => []
        ],
        'execute_callback' => function($input) {
            $theme = wp_get_theme();
            
            return [
                'name' => $theme->get('Name'),
                'version' => $theme->get('Version'),
                'author' => $theme->get('Author'),
                'description' => $theme->get('Description'),
                'template' => $theme->get_template(),
                'stylesheet' => $theme->get_stylesheet(),
                'parent_theme' => $theme->parent() ? $theme->parent()->get('Name') : null,
                'theme_uri' => $theme->get('ThemeURI'),
                'tags' => $theme->get('Tags'),
                'screenshot' => $theme->get_screenshot()
            ];
        },
        'permission_callback' => function() {
            return is_user_logged_in();
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 45. List Available Themes
    wp_register_ability('theme/list-available', [
        'label' => 'List Available Themes',
        'description' => 'Get list of all installed themes',
        'category' => 'theme',
        'input_schema' => [
            'type' => 'object',
            'properties' => []
        ],
        'execute_callback' => function($input) {
            $themes = wp_get_themes();
            $result = [];
            
            foreach ($themes as $stylesheet => $theme) {
                $result[] = [
                    'name' => $theme->get('Name'),
                    'version' => $theme->get('Version'),
                    'stylesheet' => $stylesheet,
                    'active' => ($stylesheet === get_stylesheet()),
                    'author' => $theme->get('Author')
                ];
            }
            
            return $result;
        },
        'permission_callback' => function() {
            return current_user_can('switch_themes');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 46. Get Option Value
    wp_register_ability('options/get', [
        'label' => 'Get Option',
        'description' => 'Retrieve a WordPress option value',
        'category' => 'options',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'option_name' => [
                    'type' => 'string',
                    'description' => 'Name of the option to retrieve'
                ]
            ],
            'required' => ['option_name']
        ],
        'execute_callback' => function($input) {
            $value = get_option($input['option_name']);
            
            return [
                'option_name' => $input['option_name'],
                'value' => $value,
                'exists' => ($value !== false)
            ];
        },
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
    // 47. Update Option Value
    wp_register_ability('options/update', [
        'label' => 'Update Option',
        'description' => 'Update a WordPress option value',
        'category' => 'options',
        'input_schema' => [
            'type' => 'object',
            'properties' => [
                'option_name' => [
                    'type' => 'string',
                    'description' => 'Name of the option'
                ],
                'option_value' => [
                    'description' => 'New value for the option'
                ]
            ],
            'required' => ['option_name', 'option_value']
        ],
        'execute_callback' => function($input) {
            $result = update_option($input['option_name'], $input['option_value']);
            
            return [
                'success' => $result,
                'message' => $result ? 'Option updated' : 'Option unchanged or failed'
            ];
        },
        'permission_callback' => function() {
            return current_user_can('manage_options');
        },
        'meta' => [
            'mcp' => ['public' => true, 'type' => 'tool']
        ]
    ]);
    
});

// Add admin notice when plugin is activated
add_action('admin_notices', function() {
    if (get_transient('wp-content-abilities-v3-activated')) {
        ?>
        <div class="notice notice-success is-dismissible">
            <p><strong>🎉 NEW WP Content Abilities v3.0 activated!</strong></p>
            <p>✅ <strong>48 MCP abilities</strong> registered and exposed for AI access</p>
            <ul style="list-style: disc; margin-left: 20px; margin-top: 10px;">
                <li><strong>Content Management (12):</strong> Full CRUD + revisions + search</li>
                <li><strong>Taxonomy Operations (10):</strong> Complete category & tag management</li>
                <li><strong>Media Library (7):</strong> Upload, list, update, delete + bulk alt text</li>
                <li><strong>Comments (5):</strong> Full moderation + CRUD operations</li>
                <li><strong>Site Health (3):</strong> Health check, HTTPS test, storage monitoring</li>
                <li><strong>Site Info & Users (4):</strong> Site details + user management</li>
                <li><strong>Menus (2):</strong> Menu locations & items</li>
                <li><strong>Theme (2):</strong> Theme info & available themes</li>
                <li><strong>Options (2):</strong> Get/update WordPress options</li>
            </ul>
            <p style="margin-top: 10px;"><strong>🚀 Ready for production-grade WordPress management via Claude!</strong></p>
        </div>
        <?php
        delete_transient('wp-content-abilities-v3-activated');
    }
});

// Set transient on activation
register_activation_hook(__FILE__, function() {
    set_transient('wp-content-abilities-v3-activated', true, 30);
});
