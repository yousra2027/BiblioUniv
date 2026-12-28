(() => {
    const baseUrl = (window.BIBLIO_BASE_URL || '/BiblioUniv').replace(/\/+$/, '');

    // 0. Mode sombre / clair mémorisé
    const themeToggle = document.getElementById('theme-toggle');
    if (localStorage.getItem('biblio_theme') === 'dark') {
        document.body.classList.add('dark-mode');
    }
    if (themeToggle) {
        themeToggle.addEventListener('click', () => {
            document.body.classList.toggle('dark-mode');
            const isDark = document.body.classList.contains('dark-mode');
            localStorage.setItem('biblio_theme', isDark ? 'dark' : 'light');
        });
    }

    async function postJson(url, formData) {
        const res = await fetch(url, { method: 'POST', body: formData });
        const text = await res.text();
        try {
            return { okHttp: res.ok, data: JSON.parse(text) };
        } catch {
            return { okHttp: false, data: { ok: false, message: 'Réponse serveur invalide.' } };
        }
    }

    function setAlert(el, ok, message) {
        if (!el) return;
        el.textContent = message || '';
        el.className = ok ? 'alert-success' : 'alert-error';
    }

    // 1. Recherche dynamique AJAX + filtres + pagination (9/page)
    const searchInput = document.getElementById('live-search');
    const catSelect = document.getElementById('filter-categorie');
    const dispoSelect = document.getElementById('filter-disponible');
    const resultsBox = document.getElementById('catalogue-results');
    const paginationBox = document.getElementById('catalogue-pagination');
    let searchTimer = null;

    async function loadBooks(page = 1) {
        if (!resultsBox) return;
        const params = new URLSearchParams({
            q: searchInput ? searchInput.value.trim() : '',
            categorie_id: catSelect ? catSelect.value : '0',
            disponible: dispoSelect ? dispoSelect.value : '',
            page: String(page),
        });

        try {
            const res = await fetch(`${baseUrl}/ajax/search_livres.php?${params.toString()}`);
            const data = await res.json();
            if (!data.ok) {
                resultsBox.innerHTML = `<p>${escapeHtml(data.message || 'Erreur de chargement.')}</p>`;
                return;
            }

            const livres = Array.isArray(data.livres) ? data.livres : [];
            if (!livres.length) {
                resultsBox.innerHTML = '<p>Aucun livre trouvé.</p>';
            } else {
                resultsBox.innerHTML = livres.map((livre) => {
                    const img = livre.couverture
                        ? `${baseUrl}/assets/uploads/${encodeURIComponent(livre.couverture)}`
                        : `${baseUrl}/assets/img/default-book.png`;
                    const dispo = Number(livre.nb_disponibles) > 0 ? 'Disponible' : 'Indisponible';
                    return `
                        <article class="book-card">
                            <img src="${img}" alt="${escapeHtml(livre.titre)}" onerror="this.onerror=null;this.src='${baseUrl}/assets/img/default-book.png'">
                            <h3>${escapeHtml(livre.titre)}</h3>
                            <p>${escapeHtml(livre.auteur)} — ${escapeHtml(livre.categorie || '')}</p>
                            <p>Statut : <strong>${dispo}</strong> (${escapeHtml(livre.nb_disponibles)}/${escapeHtml(livre.nb_exemplaires)})</p>
                            <a href="${baseUrl}/livre.php?id=${encodeURIComponent(livre.id)}">Voir détails</a>
                        </article>
                    `;
                }).join('');
            }

            if (paginationBox) {
                const totalPages = Math.max(1, Number(data.total_pages) || 1);
                const currentPage = Math.max(1, Number(data.page) || 1);
                let html = '';
                for (let i = 1; i <= totalPages; i++) {
                    html += `<button type="button" class="page-btn ${i === currentPage ? 'active' : ''}" data-page="${i}">${i}</button>`;
                }
                paginationBox.innerHTML = html;
                paginationBox.querySelectorAll('.page-btn').forEach((btn) => {
                    btn.addEventListener('click', () => loadBooks(Number(btn.dataset.page)));
                });
            }
        } catch {
            resultsBox.innerHTML = '<p>Impossible de charger le catalogue pour le moment.</p>';
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => loadBooks(1), 250);
        });
    }
    if (catSelect) catSelect.addEventListener('change', () => loadBooks(1));
    if (dispoSelect) dispoSelect.addEventListener('change', () => loadBooks(1));
    if (resultsBox) loadBooks(1);

    // 2. Vérification e-mail / matricule en AJAX (auth/register.php)
    const registerForm = document.getElementById('register-form') || document.querySelector('form[action*="register"]');
    const emailInput = document.querySelector('input[name="email"]');
    const matriculeInput = document.querySelector('input[name="matricule"]');
    const checkStatus = document.getElementById('register-check-status');
    let isDuplicate = false;

    async function checkRegisterAvailability() {
        if (!emailInput && !matriculeInput) return;
        const email = emailInput ? emailInput.value.trim() : '';
        const matricule = matriculeInput ? matriculeInput.value.trim() : '';
        if (!email && !matricule) {
            isDuplicate = false;
            setAlert(checkStatus, true, '');
            return;
        }

        const params = new URLSearchParams({ email, matricule });
        try {
            const res = await fetch(`${baseUrl}/ajax/check_register.php?${params.toString()}`);
            const data = await res.json();
            if (!data.ok) return;

            const msgs = [];
            if (data.email_exists) msgs.push('E-mail déjà utilisé.');
            if (data.matricule_exists) msgs.push('Matricule déjà utilisé.');
            isDuplicate = msgs.length > 0;
            setAlert(checkStatus, !isDuplicate, msgs.join(' '));
        } catch {
            // Ignorer l'erreur réseau ponctuelle lors du blur
        }
    }

    if (emailInput) emailInput.addEventListener('blur', checkRegisterAvailability);
    if (matriculeInput) matriculeInput.addEventListener('blur', checkRegisterAvailability);
    if (registerForm) {
        registerForm.addEventListener('submit', async (e) => {
            await checkRegisterAvailability();
            if (isDuplicate) {
                e.preventDefault();
                setAlert(checkStatus, false, checkStatus?.textContent || 'E-mail ou matricule déjà utilisé.');
            }
        });
    }

    // 3. Réservation AJAX (livre.php)
    const reserveBtn = document.getElementById('btn-reserver');
    const reserveMsg = document.getElementById('reserve-message');
    if (reserveBtn) {
        reserveBtn.addEventListener('click', async () => {
            const livreId = reserveBtn.dataset.livreId;
            if (!livreId) return;

            reserveBtn.disabled = true;
            const formData = new FormData();
            formData.append('livre_id', livreId);

            try {
                const { data } = await postJson(`${baseUrl}/ajax/reserver.php`, formData);
                setAlert(reserveMsg, Boolean(data.ok), data.message || 'Opération terminée.');
            } catch {
                setAlert(reserveMsg, false, 'Erreur réseau lors de la réservation.');
            } finally {
                reserveBtn.disabled = false;
            }
        });
    }

    // 4. Suppression livre AJAX (admin/livres.php)
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.btn-delete-livre');
        if (!btn) return;
        if (!confirm('Confirmer la suppression de ce livre ?')) return;

        const formData = new FormData();
        formData.append('id', btn.dataset.id || '');
        btn.disabled = true;

        try {
            const { data } = await postJson(`${baseUrl}/ajax/delete_livre.php`, formData);
            alert(data.message || 'Opération terminée.');
            if (data.ok) {
                btn.closest('tr')?.remove();
            } else {
                btn.disabled = false;
            }
        } catch {
            alert('Erreur réseau lors de la suppression.');
            btn.disabled = false;
        }
    });

    // 5. Envoi du formulaire Contact en AJAX (contact.php)
    const contactForm = document.getElementById('contact-form');
    const contactMsg = document.getElementById('contact-message');
    if (contactForm) {
        contactForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = contactForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const { data } = await postJson(`${baseUrl}/ajax/contact_submit.php`, new FormData(contactForm));
                setAlert(contactMsg, Boolean(data.ok), data.message || 'Envoi terminé.');
                if (data.ok) contactForm.reset();
            } catch {
                setAlert(contactMsg, false, 'Erreur réseau lors de l’envoi.');
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }
})();