function importSelectedToWooCommerce() {
    var selectedListings = [];
    var checkboxes = document.querySelectorAll('.import-checkbox-etsy:checked');

    checkboxes.forEach(function(checkbox) {
        var valueParts = checkbox.value.split('|');
        var importToWooCommerce = valueParts[1];

        if (importToWooCommerce === '1') {
            selectedListings.push(valueParts[0]);
        }
    });
    console.log(selectedListings);
    if (selectedListings.length > 0) {
        importToWooCommerce(selectedListings);
    } else {
        alert('No items selected for import');
    }
}

function deleteSelectedFromEtsy() {
    var selectedListings = [];
    var checkboxes = document.querySelectorAll('.import-checkbox-etsy:checked');

    checkboxes.forEach(function(checkbox) {
        var valueParts = checkbox.value.split('|');
        selectedListings.push(valueParts[0]);
    });

    if (selectedListings.length > 0) {
        deleteFromEtsy(selectedListings);
    } else {
        alert('No items selected for deletion');
    }
}

function toggleImportLink() {
    var importLink = document.getElementById('import-link');
    var deleteLink = document.getElementById('delete-link');
    var bannerContainer = document.getElementById('banner-container');
    var importCountElem = document.getElementById('import-count');
    var deleteCountElem = document.getElementById('delete-count');

    var importCount = 0;
    var deleteCount = 0;

    var checkboxes = document.querySelectorAll('.import-checkbox-etsy:checked');
    checkboxes.forEach(function(checkbox) {
        var valueParts = checkbox.value.split('|');
        var importValue = valueParts[1];

        if (importValue === '1') {
            importCount++;
        }
        deleteCount++;
    });

    // Ensure deleteLink is found before trying to set its style
    if (deleteLink) {
        deleteLink.style.display = 'inline';
    }

    // Ensure deleteCountElem is found before setting its text content
    if (deleteCountElem) {
        deleteCountElem.textContent = deleteCount;
    }

    if (importLink) {
        if (importCount > 0) {
            importLink.style.display = 'inline';
            if (importCountElem) {
                importCountElem.textContent = importCount;
            }
        } else {
            importLink.style.display = 'none';
        }
    }

    if (bannerContainer) {
        bannerContainer.style.display = (importCount > 0 || deleteCount > 0) ? 'flex' : 'none';
    }
}

function updateAllCheckboxes(isChecked) {
    // Update all checkboxes with the class '.import-checkbox-etsy'
    document.querySelectorAll('.import-checkbox-etsy').forEach(function(checkbox) {
        checkbox.checked = isChecked;
    });
	document.querySelectorAll('.select-all-checkbox').forEach(function(checkbox) {
        checkbox.checked = isChecked;
    });
	
    toggleImportLink();
}

document.addEventListener('DOMContentLoaded', function() {
    // Add event listeners for all "select all" checkboxes
    var selectAllCheckboxes = document.querySelectorAll('.select-all-checkbox');

    selectAllCheckboxes.forEach(function(selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            var isChecked = selectAllCheckbox.checked;
            updateAllCheckboxes(isChecked);
        });
    });

    // Add event listeners for individual checkboxes
    var checkboxes = document.querySelectorAll('.import-checkbox-etsy');
    checkboxes.forEach(function(checkbox) {
        checkbox.addEventListener('change', function() {
            toggleImportLink();
        });
    });

    // Initialize on page load
    toggleImportLink();

    jQuery(document).ready(function () {
        jQuery('a.activate_in_etsy').click(function (e) {
            var activation = confirm('Do you want this item to be active in your Etsy Shop?');
            if (!activation) {
                e.preventDefault();
                return;
            }
        });
    });
});
