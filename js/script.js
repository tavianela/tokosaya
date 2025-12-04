document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.toggle-description').forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.dataset.productId;
            const descriptionDiv = document.getElementById('description-' + productId);
            if (descriptionDiv.style.display === 'none') {
                descriptionDiv.style.display = 'block';
                this.textContent = 'Sembunyikan';
            } else {
                descriptionDiv.style.display = 'none';
                this.textContent = 'Baca Disini';
            }
        });
    });
});