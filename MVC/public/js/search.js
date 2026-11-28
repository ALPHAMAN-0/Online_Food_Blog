// AJAX search on home + restaurants page

(function () {
    var BASE = window.BASE_URL || '';
    var q = document.getElementById('hp-q');
    var loc = document.getElementById('hp-loc');
    var ar = document.getElementById('hp-area');
    var btn = document.getElementById('hp-go');
    var results = document.getElementById('hp-results');
    var resultsItems = document.getElementById('hp-results-items');
    var title = document.getElementById('results-title');

    if (!q || !btn || !results) return;

    function fmt(money) {
        return '৳ ' + Number(money).toFixed(2);
    }

    function escapeHtml(s) {
        var d = document.createElement('div');
        d.textContent = s || '';
        return d.innerHTML;
    }

    // same rules as upload_url() in helpers.php
    function imageUrl(path) {
        if (!path) return '';
        return /^https?:\/\//i.test(path) ? path : BASE + '/' + String(path).replace(/^\/+/, '');
    }

    // card picture, or the first letter of the name when there is no picture
    function cardImage(path, name, alt) {
        var src = imageUrl(path);
        var inner = src
            ? '<img class="card-img" src="' + escapeHtml(src) + '" alt="' + escapeHtml(alt) + '" loading="lazy">'
            : '<div class="card-img-fallback">' + escapeHtml((name || '?').charAt(0).toUpperCase()) + '</div>';
        return '<div class="card-img-wrap">' + inner + '</div>';
    }

    function renderRestaurants(list) {
        results.innerHTML = '';
        if (!list.length) {
            results.innerHTML = '<p class="no-items">No restaurants found.</p>';
            return;
        }
        list.forEach(function (r) {
            var html = '<a class="card" href="' + BASE + '/restaurants/' + r.id + '">' +
                cardImage(r.cover_image, r.name, 'Food at ' + (r.name || '')) +
                '<div class="card-body">' +
                '<h3 class="card-title">' + escapeHtml(r.name) + '</h3>' +
                '<p class="card-meta">' + escapeHtml(r.location) + ' · ' + escapeHtml(r.area) + '</p>' +
                '</div></a>';
            results.insertAdjacentHTML('beforeend', html);
        });
    }

    function renderItems(list) {
        if (!resultsItems) return;
        resultsItems.innerHTML = '';
        if (!list.length) return;
        var heading = document.createElement('h3');
        heading.textContent = 'Matching food items';
        heading.style.gridColumn = '1 / -1';
        heading.style.marginTop = '1rem';
        resultsItems.appendChild(heading);

        list.forEach(function (it) {
            var html = '<a class="card" href="' + BASE + '/menu/' + it.id + '">' +
                cardImage(it.image_path, it.name, it.name || '') +
                '<div class="card-body">' +
                '<h3 class="card-title">' + escapeHtml(it.name) + '</h3>' +
                '<p class="card-meta">' + escapeHtml(it.restaurant_name || '') + '</p>' +
                '<span class="card-price">' + fmt(it.price) + '</span>' +
                '</div></a>';
            resultsItems.insertAdjacentHTML('beforeend', html);
        });
    }

    function doSearch() {
        var params = new URLSearchParams();
        if (q.value.trim())   params.set('q', q.value.trim());
        if (loc.value.trim()) params.set('location', loc.value.trim());
        if (ar.value.trim())  params.set('area', ar.value.trim());

        fetch(BASE + '/api/search?' + params.toString())
            .then(function (r) {
                if (!r.ok) throw new Error('Network error');
                return r.json();
            })
            .then(function (data) {
                if (title) title.textContent = (q.value || loc.value || ar.value) ? 'Search results' : 'Featured restaurants';
                renderRestaurants(data.restaurants || []);
                renderItems(data.items || []);
            })
            .catch(function (err) {
                results.innerHTML = '<p class="flash flash-error">Search failed: ' + escapeHtml(err.message) + '</p>';
            });
    }

    btn.addEventListener('click', doSearch);

    // also search on enter / typing (debounced a bit)
    var timer = null;
    function onInput() {
        clearTimeout(timer);
        timer = setTimeout(doSearch, 300);
    }
    [q, loc, ar].forEach(function (el) {
        if (el) el.addEventListener('input', onInput);
    });
})();
