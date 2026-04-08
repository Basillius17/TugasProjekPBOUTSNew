/**
 * SIAKAD MINI - Main JavaScript
 * Interaktivitas: modal, search, animasi
 */

// ===== MODAL =====
function openModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) {
        overlay.classList.add('active');
        // Jangan lock body - biarkan overlay sendiri yang scroll
    }
}

function closeModal(id) {
    const overlay = document.getElementById(id);
    if (overlay) {
        overlay.classList.remove('active');
    }
}

// Tutup modal jika klik di luar
document.addEventListener('click', function (e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('active');
    }
});

// Tutup modal dengan ESC
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.modal-overlay.active').forEach(m => {
            m.classList.remove('active');
        });
    }
});

// ===== LIVE SEARCH TABLE =====
const searchInput = document.getElementById('searchInput');
if (searchInput) {
    searchInput.addEventListener('input', function () {
        const q = this.value.toLowerCase();
        document.querySelectorAll('table tbody tr').forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(q) ? '' : 'none';
        });
    });

    // Auto-submit form search on Enter
    searchInput.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            this.closest('form')?.submit();
        }
    });
}

// ===== ANIMASI PROGRESS BAR =====
function animateProgressBars() {
    document.querySelectorAll('.progress-fill').forEach(bar => {
        const target = bar.style.width;
        bar.style.width = '0%';
        setTimeout(() => { bar.style.width = target; }, 100);
    });
}

// ===== ANIMASI NILAI STAT =====
function animateNumbers() {
    document.querySelectorAll('.stat-value').forEach(el => {
        const target = parseFloat(el.textContent);
        if (isNaN(target)) return;
        let start = 0;
        const duration = 800;
        const step = target / (duration / 16);
        const isDecimal = el.textContent.includes('.');

        const timer = setInterval(() => {
            start += step;
            if (start >= target) {
                el.textContent = isDecimal ? target.toFixed(2) : Math.floor(target);
                clearInterval(timer);
            } else {
                el.textContent = isDecimal ? start.toFixed(2) : Math.floor(start);
            }
        }, 16);
    });
}

// ===== HIGHLIGHT AKTIF SIDEBAR =====
function setActiveSidebar() {
    const path = window.location.pathname;
    document.querySelectorAll('.nav-item').forEach(item => {
        const href = item.getAttribute('href') || '';
        if (path === href || path.endsWith(href.split('/').pop())) {
            item.classList.add('active');
        }
    });
}

// ===== ALERT AUTO DISMISS =====
function autoDismissAlerts() {
    document.querySelectorAll('.alert').forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });
}

// ===== TOOLTIP NILAI =====
function setupNilaiTooltips() {
    document.querySelectorAll('.badge').forEach(badge => {
        const text = badge.textContent.trim();
        const grades = {
            'A': 'Sangat Baik · Bobot 4.0',
            'A-': 'Sangat Baik · Bobot 3.7',
            'B+': 'Baik · Bobot 3.3',
            'B': 'Baik · Bobot 3.0',
            'B-': 'Cukup Baik · Bobot 2.7',
            'C+': 'Cukup · Bobot 2.3',
            'C': 'Cukup · Bobot 2.0',
            'C-': 'Kurang · Bobot 1.7',
            'D': 'Tidak Lulus Syarat · Bobot 1.0',
            'E': 'Gagal · Bobot 0.0',
        };
        if (grades[text]) {
            badge.title = grades[text];
            badge.style.cursor = 'help';
        }
    });
}

// ===== CONFIRM HAPUS =====
document.querySelectorAll('form[onsubmit]').forEach(form => {
    // Already handled via inline onsubmit
});

// ===== PRINT HELPER =====
window.addEventListener('beforeprint', () => {
    document.title = 'KHS - SIAKAD Mini';
});
window.addEventListener('afterprint', () => {
    document.title = document.querySelector('title')?.textContent || 'SIAKAD Mini';
});

// ===== INIT =====
document.addEventListener('DOMContentLoaded', () => {
    animateProgressBars();
    animateNumbers();
    setActiveSidebar();
    autoDismissAlerts();
    setupNilaiTooltips();

    // Fade-in content
    const content = document.querySelector('.page-content');
    if (content) {
        content.style.opacity = '0';
        content.style.transform = 'translateY(10px)';
        content.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
        requestAnimationFrame(() => {
            content.style.opacity = '1';
            content.style.transform = 'translateY(0)';
        });
    }
});
