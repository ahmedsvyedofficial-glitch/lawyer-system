document.addEventListener('DOMContentLoaded', function() {
    console.log("SPA Router Initialized.");

    const mainContent = document.getElementById('mainContent');
    const pageTitle = document.getElementById('pageTitle');
    const adminLinks = document.getElementById('adminLinks');
    
    // Auth Tabs Logic (for login.php)
    const tabs = document.querySelectorAll('.auth-tab');
    if (tabs.length > 0) {
        tabs.forEach(tab => {
            tab.addEventListener('click', function() {
                tabs.forEach(t => t.classList.remove('active'));
                this.classList.add('active');
                const target = this.getAttribute('data-target');
                document.querySelectorAll('.auth-form').forEach(f => f.classList.add('d-none'));
                document.getElementById(target).classList.remove('d-none');
            });
        });
    }

    // Stop if not on SPA page
    if (!mainContent) return;

    let userRole = '';

    // 1. Check Session & Initialize UI
    fetch('check_session.php')
        .then(res => {
            if (!res.ok) throw new Error('Network response was not ok');
            return res.json();
        })
        .then(user => {
            if (!user.logged_in) {
                window.location.href = 'login.php';
                return;
            }
            
            userRole = user.role;
            document.getElementById('userName').textContent = user.full_name;
            document.getElementById('userRole').textContent = (user.role === 'admin' ? 'مدير النظام' : 'موظف');
            
            if (user.role === 'admin' && adminLinks) {
                adminLinks.style.display = 'block';
            }

            const initialPage = window.location.hash.substring(1) || 'dashboard';
            loadPage(initialPage);
        })
        .catch(err => {
            console.error('Session check failed:', err);
            mainContent.innerHTML = '<div class="alert alert-danger">حدث خطأ في الاتصال بالخادم. يرجى التأكد من تشغيل MySQL.</div>';
        });

    // 2. Navigation Handler
    document.querySelectorAll('.nav-link[data-page]').forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const page = this.getAttribute('data-page');
            
            document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
            this.classList.add('active');
            
            window.location.hash = page;
            loadPage(page);
            
            // Close sidebar on mobile after click
            if (window.innerWidth < 992) {
                document.getElementById('sidebar').classList.remove('open');
            }
        });
    });

    // 3. Core Page Loader
    window.loadPage = function(page) {
        const url = `${page}.php?view=fragment`;
        
        mainContent.innerHTML = '<div class="text-center py-5"><div class="spinner-border text-primary"></div></div>';
        
        fetch(url)
            .then(res => {
                if (!res.ok) throw new Error('Page not found');
                return res.text();
            })
            .then(html => {
                mainContent.innerHTML = html;
                updateTitle(page);
                initializeDynamicFeatures();
            })
            .catch(err => {
                console.error('Load page failed:', err);
                mainContent.innerHTML = `<div class="alert alert-danger text-center">
                    <h5>خطأ في تحميل الصفحة</h5>
                    <p>تعذر الوصول إلى ${page}.php</p>
                    <button class="btn btn-primary btn-sm" onclick="loadPage('dashboard')">العودة للرئيسية</button>
                </div>`;
            });
    }

    function updateTitle(page) {
        const titles = {
            'dashboard': 'لوحة التحكم',
            'clients': 'إدارة الموكلين',
            'lawyers': 'فريق المحامين',
            'cases': 'إدارة القضايا',
            'employees': 'الموظفين',
            'finances': 'الشئون المالية'
        };
        if (pageTitle) pageTitle.textContent = titles[page] || 'النظام';
    }

    function initializeDynamicFeatures() {
        const searchInput = document.querySelector('.table-search');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const filter = this.value.toLowerCase();
                const table = document.querySelector('table');
                if (!table) return;
                const trs = table.querySelectorAll('tbody tr');
                trs.forEach(tr => {
                    const text = tr.textContent.toLowerCase();
                    tr.style.display = text.includes(filter) ? "" : "none";
                });
            });
        }

        const financeCtx = document.getElementById('financeChart');
        if (financeCtx) initChart(financeCtx);

        const sidebarToggle = document.getElementById('sidebarToggle');
        if (sidebarToggle) {
            sidebarToggle.onclick = () => {
                document.getElementById('sidebar').classList.toggle('open');
            };
        }
    }

    function initChart(ctx) {
        const labels = JSON.parse(ctx.getAttribute('data-labels') || '[]');
        const income = JSON.parse(ctx.getAttribute('data-income') || '[]');
        const expense = JSON.parse(ctx.getAttribute('data-expense') || '[]');

        if (window.myChart instanceof Chart) window.myChart.destroy();

        window.myChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    { label: 'إيرادات', data: income, borderColor: '#2ec4b6', tension: 0.4, fill: true, backgroundColor: 'rgba(46, 196, 182, 0.1)' },
                    { label: 'مصاريف', data: expense, borderColor: '#e63946', tension: 0.4, fill: true, backgroundColor: 'rgba(230, 57, 70, 0.1)' }
                ]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    window.addEventListener('hashchange', () => {
        const page = window.location.hash.substring(1) || 'dashboard';
        loadPage(page);
        document.querySelectorAll('.nav-link').forEach(l => {
            l.classList.remove('active');
            if (l.getAttribute('data-page') === page) l.classList.add('active');
        });
    });
});