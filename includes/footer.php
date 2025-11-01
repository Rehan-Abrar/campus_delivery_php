"    <!-- Footer -->
    <footer class="bg-dark text-white mt-5 py-4">
        <div class="container">
            <div class="row">
                <div class="col-md-6">
                    <h5><i class="bi bi-truck"></i> Campus Delivery System</h5>
                    <p class="mb-0">Fast, reliable delivery service for campus community</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> Campus Delivery. All rights reserved.</p>
                    <p class="mb-0"><small>Developed with <i class="bi bi-heart-fill text-danger"></i> for students</small></p>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script src="/campus_delivery_php/assets/js/main.js"></script>
    <?php if(isset($include_cart_js) && $include_cart_js): ?>
    <script src="/campus_delivery_php/assets/js/cart.js"></script>
    <?php endif; ?>
</body>
</html>
" 
