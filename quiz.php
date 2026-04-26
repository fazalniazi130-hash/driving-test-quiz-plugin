<?php
/*
Plugin Name: Advanced Quiz System FINAL UX PRO
Version: 8.3
Description: Advanced Quiz with Admin Panel, Multi Delete, SQL Import & Security Fix
*/

// ====================== ACTIVATION ======================
register_activation_hook(__FILE__, 'aq_activate_plugin');

function aq_activate_plugin() {
global $wpdb;
require_once(ABSPATH . 'wp-admin/includes/upgrade.php');

$charset_collate = $wpdb->get_charset_collate();

$sql1 = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aq_questions (
id INT AUTO_INCREMENT PRIMARY KEY,
question TEXT,
image TEXT,
option1 TEXT,
option2 TEXT,
option3 TEXT,
option4 TEXT,
opt1_img TEXT,
opt2_img TEXT,
opt3_img TEXT,
opt4_img TEXT,
correct INT
) $charset_collate;";

$sql2 = "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}aq_settings (
id INT AUTO_INCREMENT PRIMARY KEY,
timer INT DEFAULT 60,
timer_on INT DEFAULT 1,
total_q INT DEFAULT 20
) $charset_collate;";

dbDelta($sql1);
dbDelta($sql2);

if (!$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}aq_settings")) {
$wpdb->insert("{$wpdb->prefix}aq_settings", [
'timer' => 60, 'timer_on' => 1, 'total_q' => 20
]);
}
}

// ====================== ADMIN MENU ======================
add_action('admin_menu', function(){
add_menu_page('Quiz', 'Quiz', 'manage_options', 'aq', 'aq_admin', 'dashicons-format-chat', 25);
});

function aq_admin() {
global $wpdb;
$table = $wpdb->prefix . 'aq_questions';
$settings = $wpdb->prefix . 'aq_settings';

wp_enqueue_media();

// Save Single Question
if (isset($_POST['save']) && !empty($_POST['question'])) {
$data = [
'question' => sanitize_textarea_field($_POST['question']),
'image' => esc_url_raw($_POST['image'] ?? ''),
'option1' => sanitize_text_field($_POST['option1'] ?? ''),
'option2' => sanitize_text_field($_POST['option2'] ?? ''),
'option3' => sanitize_text_field($_POST['option3'] ?? ''),
'option4' => sanitize_text_field($_POST['option4'] ?? ''),
'opt1_img' => esc_url_raw($_POST['opt1_img'] ?? ''),
'opt2_img' => esc_url_raw($_POST['opt2_img'] ?? ''),
'opt3_img' => esc_url_raw($_POST['opt3_img'] ?? ''),
'opt4_img' => esc_url_raw($_POST['opt4_img'] ?? ''),
'correct' => intval($_POST['correct'])
];
$wpdb->insert($table, $data);
echo '<div class="notice notice-success is-dismissible"><p><strong>Question Added Successfully!</strong></p></div>';
}

// Delete Single
if (isset($_GET['del'])) {
$wpdb->delete($table, ['id' => intval($_GET['del'])]);
echo '<div class="notice notice-success is-dismissible"><p><strong>Question Deleted!</strong></p></div>';
}

// Delete Multiple
if (isset($_POST['delete_selected']) && !empty($_POST['ids'])) {
$ids = array_map('intval', $_POST['ids']);
$placeholders = implode(',', array_fill(0, count($ids), '%d'));
$wpdb->query($wpdb->prepare("DELETE FROM $table WHERE id IN ($placeholders)", $ids));
echo '<div class="notice notice-success is-dismissible"><p><strong>Selected Questions Deleted!</strong></p></div>';
}

// Save Settings
if (isset($_POST['save_settings'])) {
$wpdb->update($settings, [
'timer' => intval($_POST['timer']),
'timer_on' => isset($_POST['timer_on']) ? 1 : 0,
'total_q' => intval($_POST['total_q'])
], ['id' => 1]);
echo '<div class="notice notice-success is-dismissible"><p><strong>Settings Saved!</strong></p></div>';
}

// SQL Import
if (isset($_POST['import_sql']) && !empty($_FILES['sql_file']['tmp_name'])) {
$file = $_FILES['sql_file'];
if (pathinfo($file['name'], PATHINFO_EXTENSION) === 'sql') {
$sql = file_get_contents($file['tmp_name']);
if ($wpdb->query($sql) !== false) {
echo '<div class="notice notice-success is-dismissible"><p><strong>SQL Imported Successfully!</strong></p></div>';
} else {
echo '<div class="notice notice-error is-dismissible"><p>SQL Import Failed.</p></div>';
}
} else {
echo '<div class="notice notice-error is-dismissible"><p>Please upload a valid .sql file.</p></div>';
}
}

$s = $wpdb->get_row("SELECT * FROM $settings");
$rows = $wpdb->get_results("SELECT * FROM $table");
?>

<div class="wrap">
<h1>🚦 Advanced Quiz System - Admin Panel</h1>

<!-- Add Question -->
<h2>Add New Question</h2>
<form method="post">
<textarea name="question" placeholder="Enter Question Here" rows="3" style="width:100%; padding:10px;" required></textarea><br><br>

<input type="hidden" name="image" id="image">
<button type="button" onclick="uploadImage('image')" class="button">📸 Question Image</button><br><br>

<?php for($i=1; $i<=4; $i++): ?>
<input name="option<?php echo $i;?>" placeholder="Option <?php echo $i;?>" style="width:70%; padding:8px;">
<input type="hidden" name="opt<?php echo $i;?>_img" id="opt<?php echo $i;?>_img">
<button type="button" onclick="uploadImage('opt<?php echo $i;?>_img')" class="button">📸 Img</button><br><br>
<?php endfor; ?>

Correct Option:
<select name="correct" required>
<option value="1">1</option>
<option value="2">2</option>
<option value="3">3</option>
<option value="4">4</option>
</select><br><br>

<button name="save" class="button button-primary">Save Question</button>
</form>

<hr>

<!-- Settings -->
<h2>Quiz Settings</h2>
<form method="post">
Timer (seconds): <input name="timer" value="<?php echo $s->timer; ?>" style="width:80px;">
<label><input type="checkbox" name="timer_on" <?php checked($s->timer_on, 1); ?>> Enable Timer</label><br><br>

Total Questions in Quiz: <input name="total_q" value="<?php echo $s->total_q; ?>" style="width:80px;">

<br><br>
<button name="save_settings" class="button button-primary">Save Settings</button>
</form>

<hr>

<!-- SQL Import -->
<h2>Import Questions from SQL File</h2>
<form method="post" enctype="multipart/form-data">
<input type="file" name="sql_file" accept=".sql" required>
<button type="submit" name="import_sql" class="button button-primary">Import SQL File</button>
<p><small>Note: Only INSERT statements for aq_questions table.</small></p>
</form>

<hr>

<!-- All Questions -->
<h2>All Questions (<?php echo count($rows); ?>)</h2>
<form method="post">
<button type="submit" name="delete_selected" class="button button-secondary" onclick="return confirm('Delete selected questions?');">
🗑 Delete Selected
</button><br><br>

<table border="1" cellpadding="10" cellspacing="0" width="100%" style="border-collapse:collapse;">
<tr style="background:#f1f1f1;">
<th><input type="checkbox" onclick="toggleAll(this)"></th>
<th>#</th>
<th>Question</th>
<th>Action</th>
</tr>
<?php
$i = 1;
foreach($rows as $r):
?>
<tr>
<td><input type="checkbox" name="ids[]" value="<?php echo $r->id; ?>"></td>
<td><?php echo $i; ?></td>
<td><?php echo esc_html($r->question); ?></td>
<td><a href="?page=aq&del=<?php echo $r->id; ?>" onclick="return confirm('Delete this?');">Delete</a></td>
</tr>
<?php $i++; endforeach; ?>
</table>
</form>
</div>

<script>
function uploadImage(id) {
var frame = wp.media({multiple: false});
frame.on('select', function(){
var url = frame.state().get('selection').first().toJSON().url;
document.getElementById(id).value = url;
});
frame.open();
}

function toggleAll(source) {
var checkboxes = document.getElementsByName('ids[]');
for(var i = 0; i < checkboxes.length; i++) {
checkboxes[i].checked = source.checked;
}
}
</script>

<?php
}

// ====================== FRONTEND SHORTCODE ======================

add_shortcode('adv_quiz', function(){
global $wpdb;

$s = $wpdb->get_row("SELECT * FROM {$wpdb->prefix}aq_settings");
if (!$s) $s = (object)['timer'=>60, 'timer_on'=>1, 'total_q'=>20];

$q = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}aq_questions ORDER BY RAND() LIMIT " . intval($s->total_q));

ob_start();
?>

<style>
#quizBox{
max-width:750px;
margin:40px auto;
padding:25px;
border-radius:20px;
box-shadow:0 15px 40px rgba(0,0,0,0.12);
background:#ffffff;
font-family:'Segoe UI',sans-serif;
}

.title{
font-size:32px;
font-weight:700;
color:#185ABC;
text-align:center;
margin-bottom:20px;
}

.option{
padding:14px;
margin:10px 0;
border-radius:10px;
background:#f1f5f9;
cursor:pointer;
font-size:16px;
transition:0.3s;
border:2px solid transparent;
}

.option:hover{
background:#e0ecff;
border-color:#185ABC;
}

.correct{
background:#22c55e !important;
color:#fff;
}

.wrong{
background:#ef4444 !important;
color:#fff;
}

button{
background:#185ABC;
color:#fff;
padding:12px 25px;
border:none;
border-radius:10px;
cursor:pointer;
margin-top:15px;
font-size:16px;
}

button:hover{
background:#0f3e91;
}

.timer{
background:linear-gradient(45deg,#ff4e50,#f97316);
color:#fff;
padding:12px;
border-radius:10px;
margin-bottom:15px;
font-weight:bold;
text-align:center;
font-size:18px;
}

.progress-bar{
height:10px;
background:#eee;
border-radius:10px;
margin:15px 0;
overflow:hidden;
}

.progress-fill{
height:10px;
background:linear-gradient(45deg,#185ABC,#00c6ff);
width:0%;
border-radius:10px;
transition:width 0.4s;
}
</style>

<div id="quizBox">

<div id="start">
<h1 class="title">🚦 Road Signs Test</h1>

<h3 style="text-align:center;">Enter Your Name</h3>
<input id="username" style="padding:12px;width:80%;display:block;margin:auto;border-radius:8px;border:1px solid #ccc;font-size:16px;" placeholder="Your Name">

<br>
<button style="display:block;margin:auto;" onclick="startQuiz()">Start Quiz</button>
</div>

<div id="quiz" style="display:none">
<div id="timerBox" class="timer"></div>
<div class="progress-bar"><div id="progressFill" class="progress-fill"></div></div>
<p id="progress" style="font-weight:bold;text-align:center;"></p>
<div id="qbox"></div>
<button onclick="nextQ()">Next Question</button>
</div>

</div>

<script>
function isUrdu(text){
return /[\u0600-\u06FF]/.test(text);
}

let questions = <?php echo json_encode($q); ?>;
let total = questions.length;
let current = 0, score = 0, wrongList = [];
let name = "";

function startQuiz(){
name = document.getElementById("username").value.trim() || "Student";
document.getElementById("start").style.display = "none";
document.getElementById("quiz").style.display = "block";
loadQ();
startTimer();
}

function loadQ(){
let q = questions[current];
let html = `<p style="font-size:18px;font-weight:600;">${current+1}. ${q.question}</p>`;

if(q.image) html += `<img src="${q.image}" style="max-width:220px; margin:10px 0;">`;

for(let i=1; i<=4; i++){
let text = q["option"+i] || '';
let align = isUrdu(text) ? "right" : "left";
let img = q["opt"+i+"_img"];

html += `<div class="option" style="text-align:${align}" onclick="check(${i},this)">
${i}. ${text}
${img ? '<br><img src="'+img+'" style="max-width:100px;margin-top:8px;">' : ''}
</div>`;
}

document.getElementById("qbox").innerHTML = html;
document.getElementById("progress").innerText = (current+1) + " / " + total;

let percent = ((current+1)/total)*100;
document.getElementById("progressFill").style.width = percent + "%";
}

function check(i, el){
let correct = parseInt(questions[current].correct);

if(i === correct){
el.classList.add("correct");
score++;
} else {
el.classList.add("wrong");
let options = document.querySelectorAll(".option");
if(options[correct-1]) options[correct-1].classList.add("correct");
wrongList.push({...questions[current], selected: i});
}

document.querySelectorAll(".option").forEach(opt => opt.style.pointerEvents = "none");
}

function nextQ(){
current++;
if(current < total){
loadQ();
document.querySelectorAll(".option").forEach(opt => opt.style.pointerEvents = "auto");
} else {
showResult();
}
}

function showResult(){
let percent = Math.round((score / total) * 100);
let reaction = percent < 60 ? "😢 Try Again" : "🎉 Congratulations";

let html = `
<h2 style="text-align:center;">${reaction}, ${name}!</h2>
<p style="text-align:center;">Score: <strong>${score}</strong> / ${total}</p>
<p style="text-align:center;font-size:30px;font-weight:bold;">${percent}%</p>
`;

html += `<button onclick="location.reload()" style="display:block;margin:auto;">Retry Quiz</button>`;

document.getElementById("quizBox").innerHTML = html;
}

function startTimer(){
if(<?php echo (int)$s->timer_on; ?>){
let t = <?php echo (int)$s->timer; ?>;
let div = document.getElementById("timerBox");

let timerInterval = setInterval(() => {
div.innerText = "⏱ Time Left: " + t + " sec";
t--;
if(t < 0){
clearInterval(timerInterval);
showResult();
}
}, 1000);
}
}
</script>

<?php
return ob_get_clean();
});