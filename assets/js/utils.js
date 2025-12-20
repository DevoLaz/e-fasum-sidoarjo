/**
 * utils.js
 * Helper functions
 */

// Format kategori
function formatKategori(kategori) {
    const list = {
        'jalan_lalu_lintas': 'Jalan & Lalu Lintas',
        'drainase_air': 'Drainase & Air',
        'fasilitas_publik': 'Fasilitas Publik',
        'lainnya': 'Lainnya'
    };
    return list[kategori] || kategori;
}

// Format tanggal
function formatTanggal(datetime) {
    const bulan = [
        'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
        'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
    ];
    
    const date = new Date(datetime);
    const tgl = date.getDate();
    const bln = bulan[date.getMonth()];
    const thn = date.getFullYear();
    const jam = date.getHours().toString().padStart(2, '0');
    const mnt = date.getMinutes().toString().padStart(2, '0');
    
    return `${tgl} ${bln} ${thn}, ${jam}:${mnt}`;
}

// Get checked values dari checkboxes
function getCheckedValues(selector) {
    const checkboxes = document.querySelectorAll(selector + ':checked');
    return Array.from(checkboxes).map(cb => cb.value);
}

// Color interpolation helpers
function hexToRgb(hex) {
    hex = hex.replace('#', '');
    if (hex.length === 3) {
        hex = hex.split('').map(c => c + c).join('');
    }
    const num = parseInt(hex, 16);
    return {
        r: (num >> 16) & 255,
        g: (num >> 8) & 255,
        b: num & 255
    };
}

function rgbToHex(r, g, b) {
    return '#' + [r, g, b].map(x => {
        const h = x.toString(16);
        return h.length === 1 ? '0' + h : h;
    }).join('');
}

function lerpColor(c1, c2, t) {
    const r = Math.round(c1.r + (c2.r - c1.r) * t);
    const g = Math.round(c1.g + (c2.g - c1.g) * t);
    const b = Math.round(c1.b + (c2.b - c1.b) * t);
    return { r, g, b };
}

// Cek titik dalam polygon (Ray Casting)
function pointInPolygon(lat, lng, polygon) {
    let inside = false;
    const x = lng, y = lat;

    for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
        const xi = polygon[i][0], yi = polygon[i][1];
        const xj = polygon[j][0], yj = polygon[j][1];

        const intersect =
            ((yi > y) !== (yj > y)) &&
            (x < (xj - xi) * (y - yi) / (yj - yi) + xi);

        if (intersect) inside = !inside;
    }

    return inside;
}

// Toast notification (stack)
let toastCounter = 0;

function showToast(title, message, type = 'primary') {
    let toastContainer = document.getElementById('toastStackContainer');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'toastStackContainer';
        toastContainer.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 999999;
            display: flex;
            flex-direction: column;
            gap: 10px;
            max-width: 350px;
            pointer-events: none;
        `;
        document.body.appendChild(toastContainer);
    }
    
    toastCounter++;
    const toastId = 'toast-' + toastCounter;
    
    const colors = {
        success: { bg: '#198754', icon: 'bi-check-circle-fill' },
        danger: { bg: '#dc3545', icon: 'bi-exclamation-circle-fill' },
        warning: { bg: '#ffc107', icon: 'bi-exclamation-triangle-fill', textColor: '#000' },
        primary: { bg: '#0d6efd', icon: 'bi-info-circle-fill' }
    };
    
    const color = colors[type] || colors.primary;
    const textColor = color.textColor || '#fff';
    
    const toast = document.createElement('div');
    toast.id = toastId;
    toast.style.cssText = `
        background: ${color.bg};
        color: ${textColor};
        padding: 12px 16px;
        border-radius: 8px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        display: flex;
        align-items: flex-start;
        gap: 10px;
        pointer-events: auto;
        animation: toastSlideIn 0.3s ease;
    `;
    
    toast.innerHTML = `
        <i class="bi ${color.icon}" style="font-size: 18px; margin-top: 2px;"></i>
        <div style="flex: 1;">
            <strong style="display: block; font-size: 14px;">${title}</strong>
            <span style="font-size: 13px; opacity: 0.9;">${message}</span>
        </div>
        <button onclick="closeToast('${toastId}')" style="
            background: transparent;
            border: none;
            color: ${textColor};
            font-size: 18px;
            cursor: pointer;
            padding: 0;
            opacity: 0.7;
        ">&times;</button>
    `;
    
    toastContainer.insertBefore(toast, toastContainer.firstChild);
    
    setTimeout(() => closeToast(toastId), 3000);
}

function closeToast(toastId) {
    const toast = document.getElementById(toastId);
    if (toast) {
        // Tambah animasi slide out
        toast.style.animation = 'toastSlideOut 0.3s ease forwards';
        
        // Hapus setelah animasi selesai
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }
}

function showImage(src) {
    const modalImg = document.getElementById('modalImageSrc');
    if (modalImg) {
        modalImg.src = src;
        const modal = new bootstrap.Modal(document.getElementById('modalImage'));
        modal.show();
    }
}


// Sidebar Toggle
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const toggleBtn = document.getElementById('sidebarToggle');
    
    if (toggleBtn && sidebar) {
        toggleBtn.addEventListener('click', function() {
            const icon = this.querySelector('i');
            
            // Toggle classes
            sidebar.classList.toggle('show');
            this.classList.toggle('active');
            
            // Toggle icon
            if (sidebar.classList.contains('show')) {
                // Sidebar terbuka → panah ke kiri (tutup)
                icon.classList.remove('bi-chevron-right');
                icon.classList.add('bi-chevron-left');
            } else {
                // Sidebar tertutup → panah ke kanan (buka)
                icon.classList.remove('bi-chevron-left');
                icon.classList.add('bi-chevron-right');
            }
        });
        
        // Klik di luar sidebar untuk menutup (opsional)
        document.addEventListener('click', function(e) {
            if (window.innerWidth < 992) {
                if (!sidebar.contains(e.target) && !toggleBtn.contains(e.target)) {
                    sidebar.classList.remove('show');
                    toggleBtn.classList.remove('active');
                    toggleBtn.querySelector('i').classList.remove('bi-chevron-left');
                    toggleBtn.querySelector('i').classList.add('bi-chevron-right');
                }
            }
        });
    }
});