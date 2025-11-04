<?php
// Feedback Widget - Include this in any user page
// Make sure session is started and user is logged in before including this
?>

<!-- Feedback Widget -->
<div class="feedback-widget">
    <!-- Floating Feedback Button -->
    <button class="btn btn-primary feedback-btn" data-bs-toggle="modal" data-bs-target="#quickFeedbackModal" title="Give Feedback">
        <i class="fas fa-comment-alt"></i>
    </button>
</div>

<!-- Quick Feedback Modal -->
<div class="modal fade" id="quickFeedbackModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-comment-alt"></i> Quick Feedback
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="quickFeedbackForm">
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">How was your experience?</label>
                        <div class="rating-stars text-center" id="quick-rating-stars">
                            <i class="fas fa-star star" data-rating="1"></i>
                            <i class="fas fa-star star" data-rating="2"></i>
                            <i class="fas fa-star star" data-rating="3"></i>
                            <i class="fas fa-star star" data-rating="4"></i>
                            <i class="fas fa-star star" data-rating="5"></i>
                        </div>
                        <input type="hidden" name="rating" id="quick-rating-input">
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Feedback Type</label>
                        <select class="form-select" name="feedback_type" required>
                            <option value="general">General Feedback</option>
                            <option value="service">Service Quality</option>
                            <option value="facility">Facility & Equipment</option>
                            <option value="trainer">Trainer Performance</option>
                            <option value="package">Package & Pricing</option>
                            <option value="complaint">Complaint</option>
                            <option value="suggestion">Suggestion</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Subject</label>
                        <input type="text" class="form-control" name="subject" required>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Message</label>
                        <textarea class="form-control" name="message" rows="3" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Submit
                    </button>
                    <a href="feedback.php" class="btn btn-outline-primary">
                        <i class="fas fa-external-link-alt"></i> Full Feedback Form
                    </a>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.feedback-widget {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 1000;
}

.feedback-btn {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    box-shadow: 0 4px 12px rgba(0,123,255,0.3);
    border: none;
    font-size: 1.2rem;
    transition: all 0.3s ease;
}

.feedback-btn:hover {
    transform: scale(1.1);
    box-shadow: 0 6px 20px rgba(0,123,255,0.4);
}

.rating-stars {
    font-size: 2rem;
    color: #ddd;
    cursor: pointer;
    margin: 10px 0;
}

.rating-stars .star.active {
    color: #ffc107;
}

.rating-stars .star:hover {
    color: #ffc107;
}

#quickFeedbackModal .alert {
    margin-bottom: 0;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Quick feedback rating functionality
    const quickStars = document.querySelectorAll('#quick-rating-stars .star');
    const quickRatingInput = document.getElementById('quick-rating-input');
    
    quickStars.forEach(star => {
        star.addEventListener('click', function() {
            const rating = this.getAttribute('data-rating');
            quickRatingInput.value = rating;
            
            quickStars.forEach((s, index) => {
                if (index < rating) {
                    s.classList.add('active');
                } else {
                    s.classList.remove('active');
                }
            });
        });
        
        star.addEventListener('mouseover', function() {
            const rating = this.getAttribute('data-rating');
            quickStars.forEach((s, index) => {
                if (index < rating) {
                    s.style.color = '#ffc107';
                } else {
                    s.style.color = '#ddd';
                }
            });
        });
    });
    
    document.getElementById('quick-rating-stars').addEventListener('mouseleave', function() {
        const currentRating = quickRatingInput.value;
        quickStars.forEach((s, index) => {
            if (index < currentRating) {
                s.style.color = '#ffc107';
            } else {
                s.style.color = '#ddd';
            }
        });
    });
    
    // Quick feedback form submission
    document.getElementById('quickFeedbackForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        
        fetch('submit_feedback.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Show success message
                const modalBody = document.querySelector('#quickFeedbackModal .modal-body');
                modalBody.innerHTML = `
                    <div class="alert alert-success text-center">
                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                        <h5>Thank you for your feedback!</h5>
                        <p>We appreciate your input and will review it soon.</p>
                    </div>
                `;
                
                // Hide footer buttons
                document.querySelector('#quickFeedbackModal .modal-footer').style.display = 'none';
                
                // Auto close after 3 seconds
                setTimeout(() => {
                    bootstrap.Modal.getInstance(document.getElementById('quickFeedbackModal')).hide();
                }, 3000);
            } else {
                alert('Error submitting feedback: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error submitting feedback. Please try again.');
        });
    });
    
    // Reset modal when closed
    document.getElementById('quickFeedbackModal').addEventListener('hidden.bs.modal', function() {
        // Reset form
        document.getElementById('quickFeedbackForm').reset();
        quickRatingInput.value = '';
        quickStars.forEach(s => s.classList.remove('active'));
        
        // Reset modal content if it was changed
        setTimeout(() => {
            location.reload();
        }, 500);
    });
});
</script>