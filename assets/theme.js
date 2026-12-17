// Chạy sớm trong <head> để tránh nháy màn hình khi dùng giao diện tối
try { var t = localStorage.getItem('socong-theme'); if (t === 'dark' || t === 'light') document.documentElement.dataset.theme = t; } catch (e) {}
