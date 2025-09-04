<?php
require '../config.php';

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    die("⚠ Post ID missing.");
}
$id = (int) $_GET['id'];

// Fetch post
$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    die("⚠ Post not found.");
}

$message = "";

// Update post
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    $category = trim($_POST['category']);
    $body = trim($_POST['body']);
    $meta_title = trim($_POST['meta_title']);
    $meta_desc = trim($_POST['meta_desc']);

    $featured = $post['featured'];
    if (!empty($_FILES['featured']['name'])) {
        $featured = time() . "_" . basename($_FILES['featured']['name']);
        move_uploaded_file($_FILES['featured']['tmp_name'], "../uploads/posts/" . $featured);
    }

    $stmt = $pdo->prepare("UPDATE posts SET slug=?, title=?, category=?, body=?, featured=?, meta_title=?, meta_desc=? WHERE id=?");
    $stmt->execute([$slug,$title,$category,$body,$featured,$meta_title,$meta_desc,$id]);

    $message = "✅ Post updated successfully!";
    // Refresh post data
    $stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
    $stmt->execute([$id]);
    $post = $stmt->fetch();
}

// Fetch categories
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Edit Post - Admin</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
  <h1>Edit Post</h1>
  <p><a href="posts.php">⬅ Back to Posts</a></p>

  <?php if($message): ?><p style="color:green;"><?php echo $message; ?></p><?php endif; ?>

  <form method="post" enctype="multipart/form-data">
    <label>Title:</label><br>
    <input type="text" name="title" value="<?php echo htmlspecialchars($post['title']); ?>" required><br><br>

    <label>Category:</label><br>
    <select name="category" required>
      <?php foreach($categories as $c): ?>
        <option value="<?php echo $c['name']; ?>" <?php if($c['name']==$post['category']) echo "selected"; ?>>
          <?php echo $c['name']; ?>
        </option>
      <?php endforeach; ?>
    </select><br><br>

    <label>Body:</label><br>
    <textarea name="body" rows="6" required><?php echo htmlspecialchars($post['body']); ?></textarea><br><br>

    <label>Featured Image:</label><br>
    <?php if($post['featured']): ?>
      <img src="../uploads/posts/<?php echo $post['featured']; ?>" width="120"><br>
    <?php endif; ?>
    <input type="file" name="featured"><br><br>

    <label>Meta Title (SEO):</label><br>
    <input type="text" name="meta_title" value="<?php echo htmlspecialchars($post['meta_title']); ?>"><br><br>

    <label>Meta Description (SEO):</label><br>
    <textarea name="meta_desc" rows="2"><?php echo htmlspecialchars($post['meta_desc']); ?></textarea><br><br>

    <button type="submit">Update Post</button>
  </form>
</body>
</html>
