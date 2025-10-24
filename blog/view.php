<?php
session_start();
// view.php - show single blog
require_once __DIR__ . '/../config/db.php';
include __DIR__ . '/../includes/header.php';

// Get blog ID from URL
$blog_id = $_GET['id'] ?? 0;
$blog_id = intval($blog_id);

// Fetch the blog post with author info
$sql = "SELECT b.id, b.title, b.content, b.created_at, u.id AS user_id, u.username
        FROM blogPost b
        JOIN user u ON b.user_id = u.id
        WHERE b.id = $blog_id
        LIMIT 1";

$res = $conn->query($sql);

if ($res && $res->num_rows > 0) {
    $post = $res->fetch_assoc();

    // Fetch the category of this blog
    $cat_row = $conn->query("
        SELECT c.name FROM category c
        JOIN blog_category bc ON c.id = bc.category_id
        WHERE bc.blog_id = {$post['id']}
        LIMIT 1
    ")->fetch_assoc();
    $category_name = $cat_row['name'] ?? 'Uncategorized';

    // Fetch all tags of this blog
    $tags_res = $conn->query("
        SELECT t.name FROM tag t
        JOIN blog_tag bt ON t.id = bt.tag_id
        WHERE bt.blog_id = {$post['id']}
    ");
    $tags = [];
    while ($t = $tags_res->fetch_assoc()) {
        $tags[] = $t['name'];
    }
    $tags_display = !empty($tags) ? implode(', ', $tags) : 'No tags';
    ?>

    <article class="post-single">
        <h2><?php echo htmlentities($post['title']); ?></h2>
        <p class="meta">
            By <?php echo htmlentities($post['username']); ?> • 
            <?php echo $post['created_at']; ?> • 
            <b>Category:</b> <?php echo htmlentities($category_name); ?>
        </p>
        <p class="tags"><b>Tags:</b> <?php echo htmlentities($tags_display); ?></p>
        <div class="content">
            <?php echo $post['content']; // show full content ?>
        </div>
    </article>

<?php
} else {
    echo "<p>Blog not found.</p>";
}

include __DIR__ . '/../includes/footer.php';
?>
