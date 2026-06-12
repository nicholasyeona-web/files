<?php
session_start();

require_once 'cart_function.php';

$host    = 'localhost';
$db      = 'thread_shop';
$userser    = 'root';
$pass    = '';
$charset = 'utf8mb4';


$dsn     = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $userser, $pass, $options);
} catch (\PDOException $e) {
    die("Database connection error: " . $e->getMessage());
}

/* ── AUTH: REGISTER ── */
if (isset($_POST['register'])) {
    $name     = trim($_POST['name']);
    $email    = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $_SESSION['error'] = "That email is already registered.";
    } else {
        $stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
        if ($stmt->execute([$name, $email, $password])) {
            $_SESSION['user_id']   = $pdo->lastInsertId();
            $_SESSION['user_name'] = $name;
            $_SESSION['success']   = "Account created. Welcome, $name!";
        }
    }
    header("Location: product.php");
    exit;
}

/* ── AUTH: LOGIN ── */
    if (isset($_POST['login'])) {

    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {

        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'role' => $user['role'], // 🔥 从数据库拿 role
            $_SESSION['success']   = "Welcome back, " . $user['name'] . "!",
            
        ];


        header("Location: product.php");
        exit;

    } else {
        $_SESSION['error'] = "Invalid email or password.";
        header("Location: product.php");
        exit;
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: product.php");
    exit;
}
/* ── CART INIT ── */
/* ── ADD TO BAG HANDLER ── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_cart'])) {
    $product_id = isset($_POST['product_id']) ? $_POST['product_id'] : 0;
    $quantity = isset($_POST['quantity']) ? $_POST['quantity'] : 1;
    
    $result = addToBag($product_id, $quantity);
    $_SESSION[($result['success'] ? 'success' : 'error')] = $result['message'];
}
/* ── FETCH PRODUCTS ── */
$all_products = $pdo->query("SELECT * FROM products ORDER BY id ASC")->fetchAll();

/* ── PARTITION INTO SECTIONS ── */
$featured    = array_slice($all_products, 0, 8);
$bestsellers = array_slice($all_products, 0, 6);
$deals       = array_filter($all_products, fn($p) => isset($p['sale_price']) && $p['sale_price'] > 0);
if (empty($deals)) {
    $deals = array_slice($all_products, 0, 4);
}
$deals = array_values(array_slice($deals, 0, 4));

$cart_total = getCartTotal();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>THREAD — Dark Fashion</title>
    <link rel="stylesheet" href="b.css"/>
    <link rel="preconnect" href="https://fonts.googleapis.com"/>
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin/>
</head>
<body>

<!-- ═══════════════════════════════════════ HEADER ═══ -->
    <header>
        <div class="navbar">
            <div class="logo">
                <a href="product.php"><span class="logo-text">THREAD</span></a>
                
            </div>

            <div class="auth-cart-nav">
            <?php if (isset($_SESSION['user'])): ?>
                <span class="user-greeting">
                    Hi, <?= $_SESSION['user']['name'] ?>
                </span>

                <a href="my_orders.php" class="nav-auth-btn">My Orders</a>

                <a href="product.php?logout=1" class="nav-auth-btn">Logout</a>

            <?php else: ?>
                <a href="#login-modal" class="nav-auth-btn">Login</a>
                <span class="auth-divider">/</span>
                <a href="#signup-modal" class="nav-auth-btn">Sign Up</a>
            <?php endif; ?>

            <a href="bag.php" class="nav-cart-icon">
                BAG&nbsp;<span class="cart-count">(<?= $cart_total ?>)</span>
            </a>
        </div>
        </div>
    </header>

    <div class="container">

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-error"><?= ($_SESSION['error']); unset($_SESSION['error']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success"><?= ($_SESSION['success']); unset($_SESSION['success']); ?></div>
        <?php endif; ?>

        <!-- ══ HERO ══ -->
        <section id="home">
            <div class="hero-inner">
                <p class="hero-eyebrow">New Season 2025</p>
                <h1>Wear<br>What<br>Matters</h1>
                <a href="#featured" class="hero-cta">Shop Now</a>
            </div>
        </section>

        <!-- ══════════════════════════════════════════════
            TABLE 1 — CATEGORIES
        ═══════════════════════════════════════════════ -->
        <section id="categories" class="section-wrap">
            <div class="section-head">
                <h2>Categories</h2>
                <a href="#featured">View All &rarr;</a>
            </div>        
            <div class="categories-grid col-3">
                <div class=" cat-cell">
                    <div class="flip-inner">
                        <div class="front-col"><img src="images/redf.avif" /></div>
                        <div class="back-col"><img src="images/redb.avif" /></div>
                    </div>
                    <div class="cat-label"><p>Jackets</p><span>3 items</span></div>
                </div>
                <div class=" cat-cell">
                    <div class="flip-inner">
                        <div class="front-col"><img src="images/whitef.avif" /></div>
                        <div class="back-col"><img src="images/whiteb.avif" /></div>
                    </div>
                    <div class="cat-label"><p>Jackets</p><span>7 items</span></div>
                </div>
                <div class=" cat-cell">
                    <div class="flip-inner">
                        <div class="front-col"><img src="images/blackf.avif" /></div>
                        <div class="back-col"><img src="images/blackb.avif" /></div>
                    </div>
                    <div class="cat-label"><p>T-shirt</p><span>10 items</span></div>
                </div>
                <div class=" cat-cell">
                    <div class="flip-inner">
                        <div class="front-col"><img src="images/greenf.avif" /></div>
                        <div class="back-col"><img src="images/greenb.avif" /></div>
                    </div>
                    <div class="cat-label"><p>T-shirt</p><span>10 items</span></div>
                </div>
                
            </div>
        </section>

        <!-- ══════════════════════════════════════════════
            TABLE 2 — FEATURED PRODUCTS
        ═══════════════════════════════════════════════ -->
        <section id="featured" class="section-wrap">
            <div class="section-head">
                <h2>Featured Products</h2>
            </div>
            <div class="products-grid">
                <?php foreach ($featured as $i => $item): ?>
                <div class="product-card">
                    <div class="product-image-wrapper">
                       <img src="<?= (trim($item['image_path'], "'")) ?>"
                            alt="<?= ($item['title']) ?>"/>
                        <?php if ($i < 2): ?>
                            <span class="product-badge">New</span>
                        <?php elseif ($i === 3): ?>
                            <span class="product-badge badge-sale">Sale</span>
                        <?php endif; ?>
                        <form action="add_to_cart.php" method="POST">
                            <input type="hidden" name="product_id" value="<?= $item['id'] ?>"/>
                            <button type="submit" name="add_to_cart" class="add-to-cart-overlay-btn">Add to Bag</button>
                        </form>
                    </div>
                    <div class="product-info">
                        <span class="product-title"><?= ($item['title']) ?></span>
                        <div class="product-price-row">
                            <?php if (!empty($item['sale_price']) && $item['sale_price'] > 0): ?>
                                <span class="product-price-original">$<?= number_format($item['price'], 2) ?></span>
                                <span class="product-price-sale">$<?= number_format($item['sale_price'], 2) ?></span>
                            <?php else: ?>
                                <span class="product-price">$<?= number_format($item['price'], 2) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ══════════════════════════════════════════════
            TABLE 3 — BEST SELLERS
        ═══════════════════════════════════════════════ -->
        <section id="bestsellers" class="section-wrap">
            <div class="section-head">
                <h2>Best Sellers</h2>
            </div>
            <table class="bestsellers-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Item</th>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Status</th>
                        <th>Rating</th>
                        <th>Price</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $bs_categories = ['Jackets','Pants','Shirts','T-Shirts','Jackets','Pants'];
                    $bs_ratings    = ['★★★★★','★★★★★','★★★★☆','★★★★★','★★★★☆','★★★★★'];
                    $bs_statuses   = ['Hot','New','Hot','New','Hot','New'];
                    foreach ($bestsellers as $rank => $item):
                        $cat    = $bs_categories[$rank] ?? 'Apparel';
                        $rating = $bs_ratings[$rank]    ?? '★★★★☆';
                        $status = $bs_statuses[$rank]   ?? 'Hot';
                        $is_new = ($status === 'New');
                    ?>
                    <tr>
                        <td class="bs-rank"><?= str_pad($rank + 1, 2, '0', STR_PAD_LEFT) ?></td>
                        <td><img src="<?= (trim($item['image_path'], "'")) ?>"
                                alt="<?= ($item['title']) ?>"
                                class="bs-thumb"/></td>
                        <td><?= ($item['title']) ?></td>
                        <td style="color:var(--muted)"><?= $cat ?></td>
                        <td><span class="bs-tag <?= $is_new ? 'new' : '' ?>"><?= $status ?></span></td>
                        <td class="bs-stars"><?= $rating ?></td>
                        <td class="bs-price">$<?= number_format($item['price'], 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td>
                            <?php if (isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin'): ?>
                                <button>Delete</button>
                                <button>Edit</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </section>

        <!-- ══════════════════════════════════════════════
            TABLE 4 — DEALS / SALE
        ═══════════════════════════════════════════════ -->
        <section id="deals" class="section-wrap">
            <div class="section-head">
                <h2>Today's Deals</h2>
               
            </div>
            <div class="deals-grid">
                <?php
                $discounts = ['30% OFF','20% OFF','40% OFF','25% OFF'];
                $orig_mult = [1.43, 1.25, 1.67, 1.33];
                foreach ($deals as $di => $item):
                    $disc     = $discounts[$di] ?? '20% OFF';
                    $orig_p   = $item['price'] * ($orig_mult[$di] ?? 1.3);
                    $sale_p   = $item['price'];
                ?>
                <div class="deal-card">
                    <div class="deal-img-wrap">
                        <img src="<?= (trim($item['image_path'], "'")) ?>"
                            alt="<?= ($item['title']) ?>"/>
                    </div>
                    <div class="deal-body">
                        <span class="deal-discount"><?= $disc ?></span>
                        <p class="deal-title"><?= ($item['title']) ?></p>
                        <div class="deal-prices">
                            <span class="deal-original">$<?= number_format($orig_p, 2) ?></span>
                            <span class="deal-sale">$<?= number_format($sale_p, 2) ?></span>
                        </div>
                        <p class="deal-timer">Ends in <span id="timer-<?= $di ?>">--:--:--</span></p>
                        <form action="product.php" method="POST">
                            <input type="hidden" name="quantity" value="1"/> 
                            <input type="hidden" name="product_id" value="<?= $item['id'] ?>"/>
                            <button type="submit" name="add_to_cart" class="deal-btn">Add to Bag</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ══ LOGIN MODAL ══ -->
        <div id="login-modal" class="modal-overlay">
            <div class="modal-card">
                <a href="#" class="close-modal">&times;</a>
                <h3>Login In</h3>
                <p class="modal-subtitle">Welcome back. Enter your credentials below.</p>
                <form action="product.php" method="POST" class="modal-form">
                    <input type="email"    name="email"    placeholder="Email address" required/>
                    <input type="password" name="password" placeholder="Password"      required/>
                    <button type="submit"  name="login"    class="btn">Log In</button>
                </form>
                <div class="modal-footer-switch">No account? <a href="#signup-modal">Register here</a></div>
            </div>
        </div>

        <!-- ══ SIGN UP MODAL ══ -->
        <div id="signup-modal" class="modal-overlay">
            <div class="modal-card">
                <a href="#" class="close-modal">&times;</a>
                <h3>Create Account</h3>
                <p class="modal-subtitle">Join THREAD to track your orders and wishlist.</p>
                <form action="product.php" method="POST" class="modal-form">
                    <input type="text"     name="name"     placeholder="Full name"     required/>
                    <input type="email"    name="email"    placeholder="Email address" required/>
                    <input type="password" name="password" placeholder="Password"      required/>
                    <button type="submit"  name="register" class="btn">Register</button>
                </form>
                <div class="modal-footer-switch">Have an account? <a href="#login-modal">Sign in</a></div>
            </div>
        </div>

        <!-- ══ CONTACT ══ -->
        <section id="contact">
            <div class="contact-section">
                <h2 class="contact-name">Comment</h2>
                <p class="contact-sub">Subscribe for exclusive drops, early access, and member-only discounts.</p>
                <div class="contact-box">
                    <form action="#">
                        <div class="input-group"><input type="text"  placeholder="Your name"    required/></div>
                        <div class="input-group"><input type="email" placeholder="Your email"   required/></div>
                        <div class="input-group"><textarea placeholder="Your message" rows="4"  required></textarea></div>
                        <button type="submit" class="btn">Send Message</button>
                    </form>
                </div>
            </div>
        </section>

    </div><!-- /.container -->

    <footer>
        <div class="footer-strip">
            <span>&copy; <?= date('M') ?> Thread. All rights reserved.</span>
            <span>Minimal. Bold. Yours.</span>
        </div>
    </footer>

    <script>
    /* Deal countdown timers */
    (function() {//这是一个 立即执行函数表达式（Immediately Invoked Function Expression）。
        var ends = [
            new Date(Date.now() + 5*3600000 + 22*60000 + 10000),
            new Date(Date.now() + 11*3600000 + 44*60000 + 30000),
            new Date(Date.now() + 2*3600000 + 8*60000 + 45000),
            new Date(Date.now() + 18*3600000 + 3*60000 + 20000)
        ];
        function pad(n){ 
            return String(n).padStart(2,'0'); 
        }
        function tick(){
            var now = Date.now();
            ends.forEach(function(end, i){
                var el = document.getElementById('timer-' + i);
                if (!el) return;
                var diff = Math.max(0, Math.floor((end - now) / 1000));
                var h = Math.floor(diff / 3600);
                var m = Math.floor((diff % 3600) / 60);
                var s = diff % 60;
                el.textContent = pad(h) + ':' + pad(m) + ':' + pad(s);
            });
        }
        tick();
        setInterval(tick, 1000);
    })();
    </script>

</body>
</html>
