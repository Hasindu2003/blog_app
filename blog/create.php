<?php
// blog/create.php
session_start();
require_once __DIR__ . '/../config/db.php';

// Only authenticated users
if (!isset($_SESSION['user_id'])) {
    header("Location: /blog_app/auth/login.php");
    exit;
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);

    // Validate input
    if (!$title || !$content || !$category_id) {
        $message = "Title, content, and category are required.";
    } else {
        // Insert blog post
        $stmt = $conn->prepare("INSERT INTO blogPost (user_id, title, content) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $_SESSION['user_id'], $title, $content);

        if ($stmt->execute()) {
            $blog_id = $stmt->insert_id; // get the newly created blog id

            // Save the category in blog_category table
            $stmt2 = $conn->prepare("INSERT INTO blog_category (blog_id, category_id) VALUES (?, ?)");
            $stmt2->bind_param("ii", $blog_id, $category_id);
            $stmt2->execute();

            // ===== Save tags =====
            if (isset($_POST['tags']) && is_array($_POST['tags'])) {
                foreach ($_POST['tags'] as $tag_id) {
                    $tag_id = intval($tag_id);
                    $stmt_tag = $conn->prepare("INSERT INTO blog_tag (blog_id, tag_id) VALUES (?, ?)");
                    $stmt_tag->bind_param("ii", $blog_id, $tag_id);
                    $stmt_tag->execute();
                }
            }

            // Redirect to view the new blog
            header("Location: /blog_app/blog/view.php?id=$blog_id");
            exit;
        } else {
            $message = "Error: " . $conn->error;
        }
    }
}


include __DIR__ . '/../includes/header.php';
?>

<h2>Create New Post</h2>

<form method="post">
  <label>Title</label><br>
  <input type="text" name="title" required value="<?php echo isset($title) ? htmlentities($title) : ''; ?>"><br>

  <label>Content</label><br>
  <textarea name="content" required rows="12"><?php echo isset($content) ? htmlentities($content) : ''; ?></textarea><br>

        <!-- Category Dropdown -->
    <label>Category:</label><br>
    <select name="category_id" required>
        <option value="">Select Category</option>
        <?php
        // Fetch all categories from database
        $cat_result = $conn->query("SELECT * FROM category");
        while($cat = $cat_result->fetch_assoc()) {
            echo "<option value='{$cat['id']}'";
            // Keep selected value if form fails
            if(isset($_POST['category_id']) && $_POST['category_id'] == $cat['id']) echo " selected";
            echo ">{$cat['name']}</option>";
        }
        ?>
    </select><br><br>

        <label>Tags:</label><br>
    <select name="tags[]" multiple size="5">
        <?php
        $tag_result = $conn->query("SELECT * FROM tag ORDER BY name");
        while($tag = $tag_result->fetch_assoc()) {
            $selected = (isset($_POST['tags']) && in_array($tag['id'], $_POST['tags'])) ? 'selected' : '';
            echo "<option value='{$tag['id']}' $selected>{$tag['name']}</option>";
        }
        ?>
    </select>
    <p style="font-size:12px; color:#555;">Hold Ctrl (Cmd on Mac) to select multiple tags</p>

  <button type="submit">Publish</button>
</form>

<?php if($message): ?><p class="message"><?php echo htmlentities($message); ?></p><?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
