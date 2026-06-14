<?php
/**
 * Modern Dashboard Layout End Wrapper
 * Include this file at the end of dashboard pages
 */
?>
            </main>
        </div>
    </div>

    <!-- Notification Container -->
    <div id="notificationContainer" class="notification-container"></div>

    <!-- Footer Scripts -->
    <script src="/system/assets/js/utils.js"></script>
    
    <!-- Custom Page Scripts -->
    <?php if (isset($customScripts)): ?>
        <script><?= $customScripts ?></script>
    <?php endif; ?>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        /* Notification Styles */
        .notification-container {
            position: fixed;
            top: var(--spacing-lg);
            right: var(--spacing-lg);
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: var(--spacing-md);
            max-width: 400px;
        }

        .notification {
            background: var(--bg-secondary);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            padding: var(--spacing-md) var(--spacing-lg);
            display: flex;
            align-items: flex-start;
            gap: var(--spacing-md);
            animation: slideInUp var(--transition-base);
        }

        .notification-success {
            border-left: 4px solid var(--success);
        }

        .notification-error {
            border-left: 4px solid var(--danger);
        }

        .notification-warning {
            border-left: 4px solid var(--warning);
        }

        .notification-info {
            border-left: 4px solid var(--info);
        }

        .notification-icon {
            font-size: 20px;
            min-width: 20px;
            flex-shrink: 0;
        }

        .notification-success .notification-icon {
            color: var(--success);
        }

        .notification-error .notification-icon {
            color: var(--danger);
        }

        .notification-warning .notification-icon {
            color: var(--warning);
        }

        .notification-info .notification-icon {
            color: var(--info);
        }

        .notification-content {
            display: flex;
            align-items: center;
            gap: var(--spacing-md);
            flex: 1;
        }

        .notification-close {
            background: none;
            border: none;
            color: var(--text-tertiary);
            cursor: pointer;
            padding: 0;
            font-size: 18px;
            flex-shrink: 0;
        }

        .notification-close:hover {
            color: var(--text-primary);
        }

        .notification p {
            margin: 0;
            font-size: var(--text-sm);
        }

        /* Spinner Styles */
        .spinner {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: var(--spacing-md);
            padding: var(--spacing-2xl);
        }

        .spinner-border {
            width: 40px;
            height: 40px;
            border: 3px solid var(--border-color);
            border-top-color: var(--primary-600);
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        /* Table Styles */
        .table-search {
            width: 100%;
            padding: var(--spacing-sm) var(--spacing-md);
            margin-bottom: var(--spacing-md);
            background: var(--bg-tertiary);
            border: 1px solid var(--border-color);
            border-radius: var(--radius-md);
            font-size: var(--text-sm);
            color: var(--text-primary);
        }

        .table-search:focus {
            outline: none;
            border-color: var(--primary-500);
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }

        /* Form Error Styles */
        .form-control-error {
            border-color: var(--danger) !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1) !important;
        }

        .form-error-message {
            display: block;
            color: var(--danger);
            font-size: var(--text-xs);
            margin-top: var(--spacing-xs);
        }

        /* Toggle Switch */
        .toggle-switch {
            position: relative;
            display: inline-block;
            width: 50px;
            height: 24px;
        }

        .toggle-switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }

        .toggle-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: var(--border-color);
            transition: var(--transition-base);
            border-radius: 24px;
        }

        .toggle-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: var(--white);
            transition: var(--transition-base);
            border-radius: 50%;
        }

        input:checked + .toggle-slider {
            background-color: var(--primary-600);
        }

        input:checked + .toggle-slider:before {
            transform: translateX(26px);
        }

        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .notification-container {
                left: var(--spacing-md);
                right: var(--spacing-md);
                max-width: 100%;
            }
        }
    </style>
</body>
</html>
