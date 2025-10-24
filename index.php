<?php

// index.php - show list of blogs
require_once __DIR__ . '/config/db.php';
include __DIR__ . '/includes/header.php';

// ===== Handle Search & Category Filter =====
$search = $_GET['search'] ?? '';
$category_filter = $_GET['category_filter'] ?? '';
$tag_filter = $_GET['tag_filter'] ?? '';

$sql = "SELECT DISTINCT b.id, b.title, b.content, b.created_at, u.id AS user_id, u.username
        FROM blogPost b
        JOIN user u ON b.user_id = u.id
        LEFT JOIN blog_category bc ON b.id = bc.blog_id
        LEFT JOIN category c ON bc.category_id = c.id
        LEFT JOIN blog_tag bt ON b.id = bt.blog_id
        LEFT JOIN tag t ON bt.tag_id = t.id
        WHERE 1";

if ($search != '') {
    $search_escaped = $conn->real_escape_string($search);
    $sql .= " AND (b.title LIKE '%$search_escaped%' OR b.content LIKE '%$search_escaped%')";
}

if ($category_filter != '') {
    $category_filter = intval($category_filter);
    $sql .= " AND bc.category_id = $category_filter";
}

if ($tag_filter != '') {
    $tag_filter = intval($tag_filter);
    $sql .= " AND bt.tag_id = $tag_filter";
}

$sql .= " ORDER BY b.created_at DESC";

$res = $conn->query($sql);

?>

<form method="GET" action="" style="margin-bottom:20px;">
    <input type="text" name="search" placeholder="Search blogs..." value="<?php echo htmlentities($search); ?>" style="padding:8px; width:200px;">

    <select name="category_filter" style="padding:8px;">
        <option value="">All Categories</option>
        <?php
        $cat_result = $conn->query("SELECT * FROM category");
        while($cat = $cat_result->fetch_assoc()) {
            $selected = ($category_filter == $cat['id']) ? 'selected' : '';
            echo "<option value='{$cat['id']}' $selected>{$cat['name']}</option>";
        }
        ?>
    </select>

    <select name="tag_filter" style="padding:8px;">
        <option value="">All Tags</option>
        <?php
        $tag_result = $conn->query("SELECT * FROM tag ORDER BY name");
        while($tag = $tag_result->fetch_assoc()) {
            $selected = ($_GET['tag_filter'] ?? '') == $tag['id'] ? 'selected' : '';
            echo "<option value='{$tag['id']}' $selected>{$tag['name']}</option>";
        }
        ?>
    </select>

    <input type="submit" value="Filter" style="padding:8px;">
</form>

<h2>All Blogs</h2>

<?php if ($res && $res->num_rows > 0): ?>
  <div class="posts">
    <?php while ($post = $res->fetch_assoc()): ?>
      <?php
      // Fetch the category of this blog
      $cat_row = $conn->query("
          SELECT c.name FROM category c
          JOIN blog_category bc ON c.id = bc.category_id
          WHERE bc.blog_id = {$post['id']}
          LIMIT 1
      ")->fetch_assoc();
      $category_name = $cat_row['name'] ?? 'Uncategorized';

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

      <article class="post">
        <h3><a href="/blog_app/blog/view.php?id=<?php echo $post['id']; ?>">
            <?php echo htmlentities($post['title']); ?></a></h3>
        <p class="meta">By <?php echo htmlentities($post['username']); ?> • <?php echo $post['created_at']; ?> • <b>Category:</b> <?php echo htmlentities($category_name); ?></p>
        <p><?php 
            // show excerpt of content (first 250 chars)
            $excerpt = strip_tags($post['content']);
            if (mb_strlen($excerpt) > 250) {
                echo htmlentities(mb_substr($excerpt, 0, 250)) . '...';
            } else {
                echo htmlentities($excerpt);
            }
         ?></p>
        <a class="read-more" href="/blog_app/blog/view.php?id=<?php echo $post['id']; ?>">Read more</a>
      </article>
    <?php endwhile; ?>
  </div>
<?php else: ?>
  <p>No posts yet. 
  <?php if (isset($_SESSION['user_id'])): ?> 
    <a href="/blog_app/blog/create.php">Create the first post</a>
  <?php endif; ?></p>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
