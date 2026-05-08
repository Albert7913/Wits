// ── Dropdown menus ───────────────────────────────────────
function toggleMenu(button) {
  const menu = button.nextElementSibling;
  document.querySelectorAll('.dropdown-menu').forEach(m => {
    if (m !== menu) m.style.display = 'none';
  });
  menu.style.display = menu.style.display === 'block' ? 'none' : 'block';
}

document.addEventListener('click', function (e) {
  if (!e.target.closest('.post-actions')) {
    document.querySelectorAll('.dropdown-menu').forEach(m => m.style.display = 'none');
  }
});

// ── Live clock in navbar ─────────────────────────────────
function updateTime() {
  const el = document.getElementById('current-time');
  if (!el) return;
  el.textContent = new Date().toLocaleTimeString('en-GB', {
    hour: '2-digit', minute: '2-digit', second: '2-digit'
  });
}
updateTime();
setInterval(updateTime, 1000);

// ── Auto-resize comment textareas ────────────────────────
document.addEventListener('input', function (e) {
  if (e.target.tagName === 'TEXTAREA') {
    e.target.style.height = 'auto';
    e.target.style.height = e.target.scrollHeight + 'px';
  }
});

// ── Confirm before deleting a post ──────────────────────
document.addEventListener('submit', function (e) {
  const btn = e.submitter;
  if (btn && btn.classList.contains('delete')) {
    if (!confirm('Are you sure you want to delete this post?')) {
      e.preventDefault();
    }
  }
});
