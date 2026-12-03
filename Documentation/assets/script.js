document.addEventListener('DOMContentLoaded', () => {
    // --- Make wide tables horizontally scrollable on narrow screens ---
    document.querySelectorAll('.content-wrapper table').forEach((table) => {
        if (table.parentElement && table.parentElement.classList.contains('table-scroll')) return;
        const wrap = document.createElement('div');
        wrap.className = 'table-scroll';
        table.parentNode.insertBefore(wrap, table);
        wrap.appendChild(table);
    });

    // --- TOC ScrollSpy ---
    const tocLinks = document.querySelectorAll('.toc-link');
    const sections = Array.from(document.querySelectorAll('h2, h3'))
        .filter(h => h.id);

    const observerOptions = {
        rootMargin: '-100px 0px -70% 0px',
        threshold: 0
    };

    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                tocLinks.forEach(link => {
                    link.classList.remove('active');
                    if (link.getAttribute('href') === '#' + entry.target.id) {
                        link.classList.add('active');
                    }
                });
            }
        });
    }, observerOptions);

    sections.forEach(section => observer.observe(section));

    // --- Search Shortcut ---
    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
            e.preventDefault();
            document.getElementById('global-search').focus();
        }
    });

    // --- Sidebar Toggle for Submenus ---
    const subToggles = document.querySelectorAll('[data-toggle="submenu"]');
    subToggles.forEach(toggle => {
        toggle.addEventListener('click', (e) => {
            // Always prevent default for submenu toggles to act as pure dropdown triggers
            e.preventDefault();
            
            const targetId = toggle.getAttribute('data-target');
            const submenu = document.getElementById(targetId);
            const icon = toggle.querySelector('.toggle-icon');
            
            if (submenu) {
                const isOpen = submenu.classList.toggle('open');
                if (icon) icon.style.transform = isOpen ? 'rotate(90deg)' : '';
            }
        });
    });

    // --- Highlight Active Nav Item ---
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        // Prevent reload/scroll to top if clicking current page
        link.addEventListener('click', (e) => {
            if (link.href === window.location.href && !e.target.closest('.toggle-icon')) {
                e.preventDefault();
            }
        });

        if (link.href === window.location.href) {
            link.classList.add('active');
            // Auto open parent submenu if active
            const parentSub = link.closest('.submenu');
            if (parentSub) {
                parentSub.classList.add('open');
                const trigger = document.querySelector(`[data-target="${parentSub.id}"]`);
                if (trigger) {
                    const icon = trigger.querySelector('.toggle-icon');
                    if (icon) icon.style.transform = 'rotate(90deg)';
                }
            }
        }
    });

    // --- Sidebar Scroll Persistence ---
    const sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        const scrollPos = localStorage.getItem('sidebarScroll');
        if (scrollPos) {
            sidebar.scrollTop = parseInt(scrollPos, 10);
        }
        sidebar.addEventListener('scroll', () => {
            localStorage.setItem('sidebarScroll', sidebar.scrollTop);
        });
    }

    // --- Scroll Active Item Into View ---
    const activeLink = document.querySelector('.nav-link.active');
    if (activeLink) {
        activeLink.scrollIntoView({ block: 'nearest' });
    }

    // --- Search Logic (Dropdown Popover) ---
    const searchInput = document.getElementById('global-search');
    const searchContainer = document.querySelector('.search-container');
    
    // Create dropdown element
    let searchDropdown = document.createElement('div');
    searchDropdown.className = 'search-dropdown';
    if (searchContainer) {
        searchContainer.appendChild(searchDropdown);
    }

    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase().trim();
            const navLinks = document.querySelectorAll('.nav-link');
            
            if (query === '') {
                searchDropdown.classList.remove('active');
                searchDropdown.textContent = '';
                return;
            }

            const results = [];
            navLinks.forEach(link => {
            
                const href = link.getAttribute('href');
                if (href && href !== '#' && href !== './index.html' && href !== '../../../index.html') {
                    const text = link.textContent.toLowerCase();
                    if (text.includes(query)) {
                    
                        let category = '';
                        const parentGroup = link.closest('.submenu');
                        if (parentGroup) {
                            const trigger = document.querySelector(`[data-target="${parentGroup.id}"]`);
                            if (trigger) category = trigger.textContent.trim();
                        }
                        
                        results.push({
                            title: link.textContent.trim(),
                            href: href,
                            category: category
                        });
                    }
                }
            });

            if (results.length > 0) {
                searchDropdown.textContent = '';
                results.forEach(res => {
                    const a = document.createElement('a');
                    a.href = res.href;
                    a.className = 'search-result-item';
                    const inner = document.createElement('div');
                    const titleEl = document.createElement('div');
                    titleEl.className = 'result-title';
                    titleEl.textContent = res.title;
                    inner.appendChild(titleEl);
                    if (res.category) {
                        const pathEl = document.createElement('div');
                        pathEl.className = 'result-path';
                        pathEl.textContent = res.category;
                        inner.appendChild(pathEl);
                    }
                    a.appendChild(inner);
                    searchDropdown.appendChild(a);
                });
                searchDropdown.classList.add('active');
            } else {
                searchDropdown.textContent = '';
                const noResults = document.createElement('div');
                noResults.className = 'no-results-popover';
                noResults.textContent = 'No results found';
                searchDropdown.appendChild(noResults);
                searchDropdown.classList.add('active');
            }
        });

        // Close on click outside
        document.addEventListener('click', (e) => {
            if (!searchContainer.contains(e.target)) {
                searchDropdown.classList.remove('active');
            }
        });

        // Open on focus if query exists
        searchInput.addEventListener('focus', () => {
            if (searchInput.value.trim() !== '') {
                searchDropdown.classList.add('active');
            }
        });
    }

    // --- Dynamic Page Navigation ---
    const pageNav = document.querySelector('.page-navigation');
    if (pageNav) {
        const allNavLinks = Array.from(document.querySelectorAll('.sidebar-nav .nav-link'))
            .filter(link => {
                const href = link.getAttribute('href');
                return href && href !== '#' && !link.hasAttribute('data-toggle');
            });

        const currentHref = window.location.href.split('#')[0];
        const currentIndex = allNavLinks.findIndex(link => link.href.split('#')[0] === currentHref);

        if (currentIndex !== -1) {
            const prev = allNavLinks[currentIndex - 1];
            const next = allNavLinks[currentIndex + 1];

            pageNav.textContent = '';

            if (prev) {
                const a = document.createElement('a');
                a.href = prev.getAttribute('href');
                a.className = 'nav-btn prev';
                const label = document.createElement('span');
                label.className = 'nav-label';
                label.textContent = 'Previous';
                const title = document.createElement('span');
                title.className = 'nav-title';
                title.textContent = prev.textContent.trim();
                a.appendChild(label);
                a.appendChild(title);
                pageNav.appendChild(a);
            } else {
                pageNav.appendChild(document.createElement('div'));
            }

            if (next) {
                const a = document.createElement('a');
                a.href = next.getAttribute('href');
                a.className = 'nav-btn next';
                const label = document.createElement('span');
                label.className = 'nav-label';
                label.textContent = 'Next';
                const title = document.createElement('span');
                title.className = 'nav-title';
                title.textContent = next.textContent.trim();
                a.appendChild(label);
                a.appendChild(title);
                pageNav.appendChild(a);
            }
        }
    }

    // --- Code Block Copy Functionality ---
    const codeBlocks = document.querySelectorAll('pre');
    codeBlocks.forEach(block => {
        const button = document.createElement('button');
        button.className = 'copy-btn';
        button.textContent = 'Copy';
        
        button.addEventListener('click', () => {
            const code = block.innerText.replace('Copy', '').trim();
            navigator.clipboard.writeText(code).then(() => {
                button.textContent = 'Copied!';
                button.classList.add('copied');
                
                setTimeout(() => {
                    button.textContent = 'Copy';
                    button.classList.remove('copied');
                }, 2000);
            });
        });

        block.appendChild(button);
    });

    // --- Tabs Functionality ---
    const tabGroups = document.querySelectorAll('.tabs-container');
    
    tabGroups.forEach(group => {
        const buttons = group.querySelectorAll('.tab-btn');
        const contents = group.querySelectorAll('.tab-content');
        
        buttons.forEach(btn => {
            btn.addEventListener('click', () => {
                // Remove active class from all buttons and contents in this group
                buttons.forEach(b => b.classList.remove('active'));
                contents.forEach(c => c.classList.remove('active'));
                
                // Add active class to clicked button
                btn.classList.add('active');
                
                // Find and activate corresponding content
                const targetId = btn.getAttribute('data-tab');
                const targetContent = group.querySelector(`#${targetId}`);
                if (targetContent) {
                    targetContent.classList.add('active');
                }
            });
        });
    });
});
