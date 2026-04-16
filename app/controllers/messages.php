<?php
// Messages controller (admin dashboard page)
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once __DIR__ . '/../../config/config.php';

// Ensure table exists
$conn->exec("CREATE TABLE IF NOT EXISTS customer_messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  phone VARCHAR(100) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('new','read') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Handle POST actions: mark_read, delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'mark_read' && !empty($_POST['id'])) {
        $stmt = $conn->prepare('UPDATE customer_messages SET status = "read" WHERE id = ?');
        $stmt->execute([(int)$_POST['id']]);
        $_SESSION['message'] = 'Message marked as read.';
        header('Location: ?page=messages');
        exit;
    }
    if ($action === 'delete' && !empty($_POST['id'])) {
        $stmt = $conn->prepare('DELETE FROM customer_messages WHERE id = ?');
        $stmt->execute([(int)$_POST['id']]);
        $_SESSION['message'] = 'Message deleted.';
        header('Location: ?page=messages');
        exit;
    }
}

// Fetch messages
$filter = $_GET['filter'] ?? 'all';
$where = '';
$params = [];
if ($filter === 'new') { $where = "WHERE status='new'"; }
if ($filter === 'read') { $where = "WHERE status='read'"; }

$stmt = $conn->query("SELECT * FROM customer_messages $where ORDER BY created_at DESC");
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

$unreadCount = (int)$conn->query("SELECT COUNT(*) FROM customer_messages WHERE status='new'")->fetchColumn();
?>
<div class="p-6">
  <div class="flex items-center justify-between mb-6">
    <h1 class="text-2xl font-semibold">Customer Messages</h1>
    <div class="flex gap-2">
      <a href="?page=messages&filter=all" class="px-3 py-1 rounded <?= $filter==='all'?'bg-lime-600 text-white':'bg-gray-700' ?>">All</a>
      <a href="?page=messages&filter=new" class="px-3 py-1 rounded <?= $filter==='new'?'bg-lime-600 text-white':'bg-gray-700' ?>">New (<?= $unreadCount ?>)</a>
      <a href="?page=messages&filter=read" class="px-3 py-1 rounded <?= $filter==='read'?'bg-lime-600 text-white':'bg-gray-700' ?>">Read</a>
    </div>
  </div>

  <?php if (!empty($_SESSION['message'])): ?>
    <script>
      setTimeout(function(){
        document.querySelector('.message-container').style.display = 'none';
      }, 3000);
    </script>
    <div class="message-container mb-4 p-3 rounded bg-emerald-600/20 border border-emerald-600/40 text-emerald-300">
      <?= htmlspecialchars($_SESSION['message']); unset($_SESSION['message']); ?>
    </div>
  <?php endif; ?>

  <div class="overflow-x-auto bg-gray-800 rounded-lg border border-gray-700">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-700 text-gray-200">
        <tr>
          <th class="text-left px-4 py-3">#</th>
          <th class="text-left px-4 py-3">Name</th>
          <th class="text-left px-4 py-3">Phone</th>
          <th class="text-left px-4 py-3">Message</th>
          <th class="text-left px-4 py-3">Status</th>
          <th class="text-left px-4 py-3">Received</th>
          <th class="text-left px-4 py-3">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$messages): ?>
          <tr><td colspan="7" class="px-4 py-6 text-center text-gray-400">No messages found.</td></tr>
        <?php else: ?>
          <?php foreach ($messages as $i => $row): ?>
            <tr class="border-t border-gray-700 <?= $row['status']==='new' ? 'bg-gray-800' : '' ?>">
              <td class="px-4 py-3 align-top"><?= $i+1 ?></td>
              <td class="px-4 py-3 align-top font-medium"><?= htmlspecialchars($row['name']) ?></td>
              <td class="px-4 py-3 align-top">
                <a href="tel:<?= htmlspecialchars($row['phone']) ?>" class="text-lime-400 hover:underline"><?= htmlspecialchars($row['phone']) ?></a>
              </td>
              <td class="px-4 py-3 align-top whitespace-pre-wrap max-w-xl text-gray-200"><?= substr(htmlspecialchars($row['message']), 0, 10) . (strlen($row['message']) > 10 ? '...' : '') ?></td>
              <td class="px-4 py-3 align-top">
                <?php if ($row['status'] === 'new'): ?>
                  <span class="px-2 py-1 text-xs rounded bg-lime-600/20 text-lime-300 border border-lime-600/40">New</span>
                <?php else: ?>
                  <span class="px-2 py-1 text-xs rounded bg-gray-600/20 text-gray-300 border border-gray-600/40">Read</span>
                <?php endif; ?>
              </td>
              <td class="px-4 py-3 align-top text-gray-300"><?= htmlspecialchars($row['created_at']) ?></td>
              <td class="px-4 py-3 align-top">
                <button type="button"
                        class="px-3 py-1 rounded bg-indigo-600 text-white hover:bg-indigo-700 mr-2"
                        data-view-message
                        data-id="<?= (int)$row['id'] ?>"
                        data-name="<?= htmlspecialchars($row['name'], ENT_QUOTES) ?>"
                        data-phone="<?= htmlspecialchars($row['phone'], ENT_QUOTES) ?>"
                        data-message="<?= htmlspecialchars($row['message'], ENT_QUOTES) ?>"
                        data-created="<?= htmlspecialchars($row['created_at'], ENT_QUOTES) ?>"
                        data-status="<?= htmlspecialchars($row['status'], ENT_QUOTES) ?>">
                  View
                </button>
                <form method="post" class="inline">
                  <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                  <?php if ($row['status'] === 'new'): ?>
                    <button name="action" value="mark_read" class="px-3 py-1 rounded bg-lime-600 text-white hover:bg-lime-700">Mark read</button>
                  <?php endif; ?>
                </form>
                <form method="post" class="inline" onsubmit="return confirm('Delete this message?')">
                  <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                  <button name="action" value="delete" class="px-3 py-1 rounded bg-red-600 text-white hover:bg-red-700">Delete</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- View Message Modal -->
<div id="messageModal" class="fixed inset-0 hidden items-center justify-center z-50">
  <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" data-modal-close></div>
  <div class="relative mx-4 w-full max-w-2xl">
    <div class="rounded-2xl overflow-hidden shadow-2xl border border-white/10"
         style="background: radial-gradient(1200px 400px at 10% 0%, rgba(132,204,22,0.15), transparent),
                 radial-gradient(1200px 400px at 90% 0%, rgba(217,70,239,0.12), transparent),
                 rgba(31,41,55,0.98);">
      <div class="px-6 py-4 flex items-center justify-between border-b border-white/10">
        <h3 class="text-xl font-semibold text-white flex items-center gap-2">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-lime-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16v16H4z"/><path d="M22 7l-10 7L2 7"/></svg>
          Message Details
        </h3>
        <button class="text-gray-400 hover:text-white" data-modal-close>
          <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
      </div>
      <div class="p-6 space-y-4 text-gray-200">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <div>
            <div class="text-xs uppercase tracking-wider text-gray-400">Name</div>
            <div id="mName" class="mt-1 font-medium text-white">—</div>
          </div>
          <div>
            <div class="text-xs uppercase tracking-wider text-gray-400">Phone</div>
            <a id="mPhoneLink" href="#" class="mt-1 inline-flex items-center gap-2 text-lime-400 hover:underline">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92V21a2 2 0 0 1-2.18 2A19.72 19.72 0 0 1 3 5.18 2 2 0 0 1 5 3h4.09a2 2 0 0 1 2 1.72c.12.81.3 1.6.54 2.36a2 2 0 0 1-.45 2.11L10.1 11a16 16 0 0 0 6.9 6.9l1.8-1.08a2 2 0 0 1 2.11-.45c.76.24 1.55.42 2.36.54A2 2 0 0 1 22 16.92z"/></svg>
              <span id="mPhone">—</span>
            </a>
          </div>
          <div>
            <div class="text-xs uppercase tracking-wider text-gray-400">Received</div>
            <div id="mCreated" class="mt-1">—</div>
          </div>
          <div>
            <div class="text-xs uppercase tracking-wider text-gray-400">Status</div>
            <div id="mStatusWrap" class="mt-1">
              <span id="mStatus" class="px-2 py-1 text-xs rounded border">—</span>
            </div>
          </div>
        </div>
        <div>
          <div class="text-xs uppercase tracking-wider text-gray-400 mb-1">Message</div>
          <div id="mMessage" class="whitespace-pre-wrap break-words bg-gray-900/60 p-4 rounded-lg border border-gray-700 max-h-80 overflow-y-auto"></div>
        </div>
      </div>
      <div class="px-6 py-4 border-t border-white/10 flex items-center justify-between">
        <form id="modalMarkReadForm" method="post" class="inline">
          <input type="hidden" name="id" value="">
          <button name="action" value="mark_read" class="px-4 py-2 rounded bg-lime-600 text-white hover:bg-lime-700">Mark read</button>
        </form>
        <div class="flex items-center gap-2">
          <form id="modalDeleteForm" method="post" class="inline" onsubmit="return confirm('Delete this message?')">
            <input type="hidden" name="id" value="">
            <button name="action" value="delete" class="px-4 py-2 rounded bg-red-600 text-white hover:bg-red-700">Delete</button>
          </form>
          <button class="px-4 py-2 rounded bg-gray-700 text-white hover:bg-gray-600" data-modal-close>Close</button>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function(){
  const modal = document.getElementById('messageModal');
  const nameEl = document.getElementById('mName');
  const phoneEl = document.getElementById('mPhone');
  const phoneLink = document.getElementById('mPhoneLink');
  const msgEl = document.getElementById('mMessage');
  const createdEl = document.getElementById('mCreated');
  const statusEl = document.getElementById('mStatus');
  const markForm = document.getElementById('modalMarkReadForm');
  const delForm = document.getElementById('modalDeleteForm');

  function openModal() { modal.classList.remove('hidden'); modal.classList.add('flex'); }
  function closeModal() { modal.classList.add('hidden'); modal.classList.remove('flex'); }

  document.querySelectorAll('[data-view-message]').forEach(btn => {
    btn.addEventListener('click', () => {
      const id = btn.getAttribute('data-id');
      const name = btn.getAttribute('data-name') || '';
      const phone = btn.getAttribute('data-phone') || '';
      const message = btn.getAttribute('data-message') || '';
      const created = btn.getAttribute('data-created') || '';
      const status = btn.getAttribute('data-status') || '';

      nameEl.textContent = name;
      phoneEl.textContent = phone;
      phoneLink.href = phone ? ('tel:' + phone) : '#';
      msgEl.innerHTML = (message || '').replace(/\n/g, '<br>');
      createdEl.textContent = created;
      statusEl.textContent = status === 'new' ? 'New' : 'Read';
      statusEl.className = 'px-2 py-1 text-xs rounded border ' + (status === 'new' ? 'bg-lime-600/20 text-lime-300 border-lime-600/40' : 'bg-gray-600/20 text-gray-300 border-gray-600/40');

      if (markForm) markForm.querySelector('input[name="id"]').value = id;
      if (delForm) delForm.querySelector('input[name="id"]').value = id;

      openModal();
    });
  });

  modal.querySelectorAll('[data-modal-close]').forEach(el => el.addEventListener('click', closeModal));
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeModal(); });
});
</script>
