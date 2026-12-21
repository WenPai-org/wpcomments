(function () {
    'use strict';

    function toggleHidden(el, shouldShow) {
        if (!el) {
            return;
        }
        el.hidden = !shouldShow;
    }

    function initBasicLinkage() {
        var disableToggle = document.querySelector('input[type="checkbox"][name="wpcomments_disable_comments"]');
        var privateToggle = document.querySelector('input[type="checkbox"][name="wpcomments_enable_private_comments"]');
        var limiterToggle = document.querySelector('input[type="checkbox"][name="wpcomments_enable_comment_limiter"]');
        var privateCard = document.getElementById('wpcomments-private-options-card');
        var limiterCard = document.getElementById('wpcomments-limiter-options-card');

        var dependentNames = [
            'wpcomments_enable_validation',
            'wpcomments_enable_remove_website_field',
            'wpcomments_enable_private_comments',
            'wpcomments_enable_comment_limiter'
        ];

        function syncBasic() {
            var isDisabled = !!(disableToggle && disableToggle.checked);

            dependentNames.forEach(function (name) {
                var input = document.querySelector('input[type="checkbox"][name="' + name + '"]');
                if (!input) {
                    return;
                }
                var row = input.closest('.simple-row');
                var isLocked = input.getAttribute('data-network-locked') === '1';
                if (!isLocked) {
                    input.disabled = isDisabled;
                }
                if (row) {
                    row.classList.toggle('wpcomments-row-dimmed', isDisabled || isLocked);
                }
            });

            toggleHidden(privateCard, !isDisabled && !!(privateToggle && privateToggle.checked));
            toggleHidden(limiterCard, !isDisabled && !!(limiterToggle && limiterToggle.checked));
        }

        if (disableToggle) {
            disableToggle.addEventListener('change', syncBasic);
        }
        if (privateToggle) {
            privateToggle.addEventListener('change', syncBasic);
        }
        if (limiterToggle) {
            limiterToggle.addEventListener('change', syncBasic);
        }
        if (disableToggle || privateToggle || limiterToggle) {
            syncBasic();
        }
    }

    function initFeaturesLinkage() {
        var reportToggle = document.querySelector('input[type="checkbox"][name="wpcomments_enable_report_comments"]');
        var reportCard = document.getElementById('wpcomments-report-options-card');
        if (!reportToggle || !reportCard) {
            return;
        }
        function syncReport() {
            toggleHidden(reportCard, reportToggle.checked);
        }
        reportToggle.addEventListener('change', syncReport);
        syncReport();
    }

    function initNotificationsLinkage() {
        var emailToggle = document.querySelector('input[type="checkbox"][name="wpcomments_enable_email_notification"]');
        var emailCard = document.getElementById('wpcomments-email-options-card');
        if (emailToggle && emailCard) {
            var syncEmail = function () {
                toggleHidden(emailCard, emailToggle.checked);
            };
            emailToggle.addEventListener('change', syncEmail);
            syncEmail();
        }

        var subjectRadios = document.querySelectorAll('input[name="wpcomments_email_subject_type"]');
        var customSubjectRow = document.getElementById('wpcomments-custom-subject-row');
        if (subjectRadios.length && customSubjectRow) {
            var syncSubject = function () {
                var checked = document.querySelector('input[name="wpcomments_email_subject_type"]:checked');
                toggleHidden(customSubjectRow, !!(checked && checked.value === 'custom'));
            };
            subjectRadios.forEach(function (radio) {
                radio.addEventListener('change', syncSubject);
            });
            syncSubject();
        }
    }

    function initNetworkOptionButtons() {
        var selectAll = document.getElementById('select-all-options');
        var deselectAll = document.getElementById('deselect-all-options');
        var resetDefault = document.getElementById('reset-default-options');
        var boxes = document.querySelectorAll('input[name="wpcomments_network_controlled_options[]"]');
        if (!boxes.length) {
            return;
        }

        if (selectAll) {
            selectAll.addEventListener('click', function () {
                boxes.forEach(function (cb) {
                    cb.checked = true;
                });
            });
        }
        if (deselectAll) {
            deselectAll.addEventListener('click', function () {
                boxes.forEach(function (cb) {
                    cb.checked = false;
                });
            });
        }
        if (resetDefault) {
            var defaults = [
                'wpcomments_disable_comments',
                'wpcomments_enable_validation',
                'wpcomments_enable_role_badge'
            ];
            resetDefault.addEventListener('click', function () {
                boxes.forEach(function (cb) {
                    cb.checked = defaults.indexOf(cb.value) !== -1;
                });
            });
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        initBasicLinkage();
        initFeaturesLinkage();
        initNotificationsLinkage();
        initNetworkOptionButtons();
    });
})();
