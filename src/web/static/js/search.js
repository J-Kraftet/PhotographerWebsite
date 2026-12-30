document.addEventListener("DOMContentLoaded", () => {
    const form = document.getElementById('search-form');
    const input = document.getElementById('search-input');
    const results = document.getElementById('search-results');

    async function runSearch() {
        const query = input.value.trim();

        if (query === '') {
            results.innerHTML = '';
            return;
        }

        const response = await fetch('/search?q=' + encodeURIComponent(query));
        const data = await response.json();

        if (!response.ok || !data.success) {
            results.innerHTML = '<p>Wystąpił błąd podczas wyszukiwania.</p>';
            return;
        }

        results.innerHTML = data.html;
    }

    input.addEventListener('input', runSearch);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        runSearch();
    });
});
