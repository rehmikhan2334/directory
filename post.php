<?php
// Single post (blog article, event, job, deal, discussion). Blog: comments + sidebar.
require 'includes/init.php';

$sel = "SELECT p.*, u.role AS author_role, u.name AS author_name, u.bio AS author_bio, mp.company, mp.slug AS member_slug, mp.logo, mp.tagline FROM posts p
        JOIN users u ON u.id = p.user_id LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
        WHERE p.status = 'published' AND u.status = 'active' AND ";
$p = get('slug') !== '' ? db_one($sel . "p.slug = ?", [get('slug')]) : db_one($sel . "p.id = ?", [(int)get('id')]);

if (!$p) {
    http_response_code(404);
    $pageTitle = 'Not found';
    require 'includes/header.php';
    echo '<div class="container section"><div class="card empty"><i class="fa-regular fa-file"></i><h3>Article not found</h3><a class="btn" href="' . url('blog.php') . '">Browse articles</a></div></div>';
    require 'includes/footer.php';
    exit;
}
$isBlog = $p['type'] === 'blog';
$byStaff = in_array($p['author_role'], ['admin', 'staff'], true);

// Comments (blog only, moderated)
if ($isBlog && is_post()) {
    csrf_check();
    $name = post('name');
    $email = post('email');
    if (post('website_hp') !== '') redirect('post.php?slug=' . urlencode($p['slug']));
    if ($name === '' || !valid_email($email) || mb_strlen(post('comment')) < 3) {
        flash('error', 'Please add your name, a valid email and a comment.');
    } else {
        db_exec("INSERT INTO post_comments (post_id, user_id, name, email, comment, status) VALUES (?, ?, ?, ?, ?, ?)",
            [(int)$p['id'], current_user()['id'] ?? null, mb_substr($name, 0, 150), $email, mb_substr(post('comment'), 0, 3000), is_admin() ? 'approved' : 'pending']);
        flash('success', is_admin() ? 'Comment posted.' : 'Thanks! Your comment will appear after moderation.');
    }
    redirect('post.php?slug=' . urlencode($p['slug']) . '#comments');
}

db_exec("UPDATE posts SET views = views + 1 WHERE id = ?", [(int)$p['id']]);
$comments = $isBlog ? db_all("SELECT * FROM post_comments WHERE post_id = ? AND status = 'approved' ORDER BY id", [(int)$p['id']]) : [];
$more = db_all("SELECT p.*, mp.company FROM posts p JOIN users u ON u.id = p.user_id LEFT JOIN member_profiles mp ON mp.user_id = p.user_id
                WHERE p.type = ? AND p.id <> ? AND p.status = 'published' AND u.status = 'active' ORDER BY p.id DESC LIMIT 3", [$p['type'], (int)$p['id']]);
$types = post_types();
$author = $byStaff ? setting('site_name') . ' Editorial Team' : ($p['company'] ?: $p['author_name']);
$canonical = site_base_url() . url('post.php?slug=' . urlencode($p['slug']));
$readMin = max(1, (int)round(str_word_count(strip_tags((string)$p['content'])) / 200));

$pageTitle = $p['title'];
$metaDesc = mb_strimwidth(trim(preg_replace('/\s+/', ' ', strip_tags((string)$p['content']))), 0, 155, '…');
$ogType = 'article';
if ($p['image']) $ogImage = img_url($p['image']);
if ($isBlog) {
    $jsonLd = [['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $p['title'], 'description' => $metaDesc,
        'datePublished' => date('c', strtotime($p['created_at'])), 'mainEntityOfPage' => $canonical,
        'author' => ['@type' => $byStaff ? 'Organization' : 'Person', 'name' => $author],
        'publisher' => ['@type' => 'Organization', 'name' => setting('site_name')]] + ($p['image'] ? ['image' => (preg_match('#^https?://#', $p['image']) ? $p['image'] : site_base_url() . img_url($p['image']))] : [])];
}
require 'includes/header.php';
?>
<div class="container section">
  <div class="breadcrumb" style="margin-bottom:16px"><a href="<?= url('index.php') ?>">Home</a> / <a href="<?= url($isBlog ? 'blog.php' : 'posts.php?type=' . $p['type']) ?>"><?= $isBlog ? 'Blog' : e($types[$p['type']]) ?></a> / <?= e(mb_strimwidth($p['title'], 0, 50, '…')) ?></div>
  <div class="<?= $isBlog ? 'layout-sidebar right' : 'narrow-wide' ?>">
    <div>
      <article class="article">
        <?php if ($p['image']): ?><img class="article-img" src="<?= img_url($p['image']) ?>" alt=""><?php endif; ?>
        <div class="article-body">
          <span class="tag"><?= e($isBlog && !empty($p['category']) ? $p['category'] : $types[$p['type']]) ?></span>
          <h1 style="margin-top:12px"><?= e($p['title']) ?></h1>
          <div class="meta">
            <span><i class="fa-regular fa-user"></i> <?= e($author) ?></span>
            <span><i class="fa-regular fa-calendar"></i> <?= date('M j, Y', strtotime($p['created_at'])) ?></span>
            <?php if ($isBlog): ?><span><i class="fa-regular fa-clock"></i> <?= $readMin ?> min read</span><?php endif; ?>
            <?php if ($p['type'] === 'event' && $p['event_date']): ?><span><i class="fa-solid fa-calendar-day"></i> <?= date('l, M j, Y', strtotime($p['event_date'])) ?></span><?php endif; ?>
            <?php if ($p['type'] === 'coupon' && $p['event_date']): ?><span><i class="fa-regular fa-clock"></i> Valid till <?= date('M j, Y', strtotime($p['event_date'])) ?></span><?php endif; ?>
            <?php if ($p['location']): ?><span><i class="fa-solid fa-location-dot"></i> <?= e($p['location']) ?></span><?php endif; ?>
            <?php if ($p['price']): ?><span><i class="fa-solid fa-tag"></i> <?= e($p['price']) ?></span><?php endif; ?>
          </div>
          <div class="content prose">
            <?php // Admin/staff articles may contain formatting HTML; member posts are plain text ?>
            <?= $byStaff ? $p['content'] : nl2br(e($p['content'])) ?>
          </div>
          <?php if ($p['type'] === 'coupon'): ?>
            <div class="alert alert-success" style="margin-top:24px">Mention this offer to <b><?= e($p['company']) ?></b>: <b><?= e($p['price']) ?></b></div>
          <?php endif; ?>
          <?php if ($isBlog): ?>
            <div class="med-disclaimer" style="margin-top:28px"><i class="fa-solid fa-circle-info"></i> This article is for general information and is not medical advice. Talk to a qualified healthcare provider about your situation.</div>
          <?php endif; ?>
          <div class="share-row">
            <span class="muted small">Share:</span>
            <a target="_blank" rel="noopener" href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($canonical) ?>" aria-label="Share on Facebook"><i class="fa-brands fa-facebook-f"></i></a>
            <a target="_blank" rel="noopener" href="https://twitter.com/intent/tweet?url=<?= urlencode($canonical) ?>&text=<?= urlencode($p['title']) ?>" aria-label="Share on X"><i class="fa-brands fa-x-twitter"></i></a>
            <a target="_blank" rel="noopener" href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($canonical) ?>" aria-label="Share on LinkedIn"><i class="fa-brands fa-linkedin-in"></i></a>
            <a href="mailto:?subject=<?= rawurlencode($p['title']) ?>&body=<?= rawurlencode($canonical) ?>" aria-label="Share by email"><i class="fa-regular fa-envelope"></i></a>
          </div>
          <?php if ($isBlog && $byStaff): ?>
          <div class="author-box"><span class="logo-mark" style="width:56px !important;height:56px !important"><?= brand_mark_svg(52) ?></span>
            <div><div class="muted small">Written by</div><b style="color:var(--ink)"><?= e($author) ?></b><div class="muted small"><?= e($p['author_bio'] ?: 'Our editorial team writes general, plain-language guides. They are not medical advice.') ?></div></div></div>
          <?php endif; ?>
          <?php if (!$byStaff && $p['member_slug']): ?>
          <a class="author-box" href="<?= url('profile.php?slug=' . urlencode((string)$p['member_slug'])) ?>" style="color:inherit">
            <img src="<?= img_url($p['logo']) ?>" alt="">
            <div><div class="muted small">Posted by</div><b style="color:var(--ink)"><?= e($p['company']) ?></b><div class="muted small"><?= e($p['tagline']) ?></div></div>
            <span class="btn btn-sm btn-light" style="margin-left:auto">View profile</span>
          </a>
          <?php endif; ?>
        </div>
      </article>

      <?php if ($isBlog): ?>
      <div class="card" id="comments" style="margin-top:24px">
        <h2 class="card-title"><i class="fa-regular fa-comments"></i> Comments (<?= count($comments) ?>)</h2>
        <?php foreach ($comments as $c): ?>
          <div class="comment">
            <div class="avatar"><?= e(mb_strtoupper(mb_substr($c['name'], 0, 1))) ?></div>
            <div><b><?= e($c['name']) ?></b> <span class="muted small"><?= time_ago($c['created_at']) ?></span><p><?= nl2br(e($c['comment'])) ?></p></div>
          </div>
        <?php endforeach; ?>
        <?php if (!$comments): ?><p class="muted">No comments yet.</p><?php endif; ?>
        <h3 style="margin-top:18px">Leave a comment</h3>
        <form method="post" class="form">
          <?= csrf_field() ?>
          <input type="text" name="website_hp" value="" style="display:none" tabindex="-1" autocomplete="off">
          <div class="form-row">
            <div><label>Name</label><input type="text" name="name" value="<?= e(current_user()['name'] ?? '') ?>" required></div>
            <div><label>Email <span class="muted small">(not published)</span></label><input type="email" name="email" value="<?= e(current_user()['email'] ?? '') ?>" required></div>
          </div>
          <label>Comment</label><textarea name="comment" rows="4" required placeholder="Please don't share personal medical details."></textarea>
          <button class="btn" type="submit">Post comment</button>
          <p class="small muted" style="margin-top:8px">Comments are moderated before they appear.</p>
        </form>
      </div>
      <?php endif; ?>
    </div>
    <?php if ($isBlog) require 'includes/blog_sidebar.php'; ?>
  </div>
</div>
<?php if ($more): ?>
<section class="section section-white">
  <div class="container">
    <div class="section-head"><div><h2><?= $isBlog ? 'Related articles' : 'More ' . strtolower(e($types[$p['type']])) ?></h2></div></div>
    <div class="grid grid-3"><?php foreach ($more as $p) include 'includes/post_card.php'; ?></div>
  </div>
</section>
<?php endif; ?>
<?php require 'includes/footer.php'; ?>
