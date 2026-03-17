document.addEventListener('DOMContentLoaded', function() {
    // Add click event listeners to all like buttons
    document.querySelectorAll('.like-review-btn').forEach(button => {
        button.addEventListener('click', function() {
            const reviewId = this.dataset.reviewId;
            const likeCountElement = this.querySelector('.like-count');
            
            // Send AJAX request to like/unlike the review
            fetch('review-like.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `review_id=${reviewId}`
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update like count
                    likeCountElement.textContent = data.like_count;
                    
                    // Toggle like button state
                    if (this.classList.contains('liked')) {
                        this.classList.remove('liked');
                        this.classList.remove('btn-danger');
                        this.classList.add('btn-outline-danger');
                    } else {
                        this.classList.add('liked');
                        this.classList.remove('btn-outline-danger');
                        this.classList.add('btn-danger');
                    }
                } else {
                    // Show error message if user is not logged in
                    if (data.message === 'Oturum açmanız gerekiyor.') {
                        window.location.href = 'login.php';
                    } else {
                        alert(data.message);
                    }
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while processing your request.');
            });
        });
    });
}); 