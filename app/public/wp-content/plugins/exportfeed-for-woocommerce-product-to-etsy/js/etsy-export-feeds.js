var feedajaxhost = "";
var category_lookup_timer;
//the commands are WordPress defaults, declared as variables so Joomla can replace them
var feedIdentifier = 0; //A value we create and inform the server of that allows us to track errors during feed generation
// var feed_id = 0; //A value the server gives us if we're in a feed that exists already. Will be needed when we want to set overrides specific to this feed
var feedFetchTimer = null;
var localCategories = {children: []};
var chosen_merchant = '';
var feed_type = '';
var security_nonce = jQuery('#_wpnonce').val();
var this_item;
var etcpf_AjaxCall = null;
var TotalItemSelected;
var ErrorSolved = false;
var totalSuccessUploads = 0;
var totalErrorUploads = 0;
var totalProducts = 0;

function etcpf_googleParseFetchCategoryResult(res) {
    document.getElementById("categoryList").innerHTML = res;
    if (res.length > 0) {
        document.getElementById("categoryList").style.border = "1px solid #A5ACB2";
        document.getElementById("categoryList").style.display = "inline";
    } else {
        document.getElementById("categoryList").style.border = "0px";
        document.getElementById("categoryList").style.display = "none";
        document.getElementById("categoryList").style.display = "none";
        document.getElementById("remote_category").value = "";
    }
}

function etcpf_sync_all_orders_premium() {
    jQuery('#ajax-loader-cat-import').show();
    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            receipt_id: 'sync_all',
            action: 'exportfeed_etsy',
            feedpath: ETCPF.syncPremiumOrder,
            security: ETCPF.ETCPF_nonce
        }
        , success: function (res) {
            location.reload(true)
        }
    });
}

function etcpf_sync_order_manually(receiptid) {
    jQuery('#ajax-loader-cat-import').show();
    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            receipt_id: receiptid,
            action: 'exportfeed_etsy',
            feedpath: ETCPF.syncPremiumOrder,
            security: ETCPF.ETCPF_nonce
        },
		success: function (res) {
			console.log(res)
			let response = JSON.parse(res);
            if (response.message == 'Product is out of stock.')
            alert('This Product with matching SKU in this order is out of stock in WooCommerce.');

			if (response.message == 'Product not found.')
            alert('The Product in this order is not found in WooCommerce.');

			location.reload();

        },
    });
}

function etcpf_googleParseFetchLocalCategories(res) {
    localCategories = jQuery.parseJSON(res);
}

function etcpf_googleParseGetFeedResults(res, btn) {

    //Stop the intermediate status interval
    window.clearInterval(feedFetchTimer);
    feedFetchTimer = null;
    jQuery('#feed-status-display').html("");

    results = jQuery.parseJSON(res);
    //Show results
    jQuery('#feed-message-display').html('');
    if (results.errors.length > 0) {
        jQuery('#feed-error-display').html(results.errors);
        return;
    }
    if (results.errorsreport != null && results.errorsreport.length > 0) {
        location.replace(results.errorUrl);
        return;
    } else {
        jQuery('#feed-status-display').html("Feed has been generated Successsfully!!!. Click to view feed above to view feed.<br> OR go to <a href='" + window.location.protocol + "//" + window.location.hostname + "/wp-admin/admin.php?page=etsy-export-feed-manage" + "'>Manage Listings</a>");
        if (results.url.length > 0) {
            var view_feed = '<a href = "' + results.url + '" target="_blank" class="button button-primary button-hero" style="height: 35px;line-height: 35px;padding: 0 25px; margin: 10px auto;">View Feed</a>';
            jQuery('#feed-error-display').html(view_feed);
        }
        return;
    }
    if (results.errors.length > 0)
        jQuery('#feed-error-display').html(results.errors);
}
function etcpf_openCreatedFeed(url) {
    window.open(url);
}


function etcpf_googleParseUploadFeedResults(res, provider) {

    //Stop the intermediate status interval
    window.clearInterval(feedFetchTimer);
    feedFetchTimer = null;
    jQuery('#feed-error-display2').html("");
    jQuery('#feed-status-display2').html("Uploading feed...");

    var results = jQuery.parseJSON(res);

    //Show results
    if (results.url.length > 0) {
        jQuery('#feed-error-display2').html("&nbsp;");
        //window.open(results.url);
        var data = {content: results.url, provider: provider};
        jQuery('.remember-field').each(function () {
            data[this.name] = this.value;
        });
    }
    if (results.errors.length > 0) {
        jQuery('#feed-error-display2').html(results.errors);
        jQuery('#feed-status-display2').html("");
    }
}

function etcpf_googleParseUploadFeedResultstatus(data, id) {

}

function etcpf_googleParseGetFeedStatus(res) {
    if (feedFetchTimer != null)
        jQuery('#feed-status-display').html(res);
}

function etcpf_googleParseUploadFeedStatus(res) {
    if (feedFetchTimer != null)
        jQuery('#feed-status-display2').html(res);
}


function etcpf_googleParseSelectFeedChange(res, merchant) {
    if (merchant == 'Productlistraw') {
        jQuery('.hndle').html('Create Listings (Raw Product Feed)');
        jQuery('.feed-here').html(res);

    } else {
        jQuery('#feedPageBody').html(res);

    }
    etcpf_googleDoFetchLocalCategories();
}

function etcpf_googleParseUpdateSetting(res) {
    jQuery('#updateCustomSettingMessage').html(res);
}

function etcpf_googleDoEraseMappings(service_name) {
    var r = confirm("This will clear your current Attribute Mappings including saved Maps from previous attributes. Proceed?");
    if (r == true) {
        jQuery.ajax({
            type: "post",
            url: ajaxurl,
            data: {
                service_name: service_name,
                action: 'exportfeed_etsy',
                feedpath: ETCPF.cmdMappingsErase,
                security: ETCPF.ETCPF_nonce
            },
            success: function (res) {
                ETCPF_erase_confirmation(res)
            }
        });
    }
}

function etcpf_googleDoFetchCategory(service_name, partial_data) {
    var shopID = jQuery("#edtRapidCartShop").val();
    if (shopID == null)
        shopID = "";
    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            service_name: service_name,
            partial_data: partial_data,
            shop_id: shopID,
            feedpath: ETCPF.cmdFetchCategory,
            action: 'exportfeed_etsy',
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            etcpf_googleParseFetchCategoryResult(res)
        }
    });
}

function etcpf_googleDoFetchCategory_1(service_name, selector) {
    var partial_data = selector.value;
    var shopID = jQuery("#edtRapidCartShop").val();
    if (shopID == null)
        shopID = "";
    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            service_name: service_name,
            partial_data: partial_data,
            shop_id: shopID,
            feedpath: ETCPF.cmdFetchCategory_custom,
            action: 'exportfeed_etsy',
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            etcpf_googleParseFetchCategoryResult_1(res, selector)
        }
    });
}

function etcpf_googleParseFetchCategoryResult_1(res, selector) {
    jQuery('.no_remote_category').css('display', 'none');
    var list = jQuery(selector).parent().siblings('.categoryList');
    jQuery(list).html(res);
    if (res.length > 0) {
        jQuery(list).css('border', '1px solid #A5ACB2');
        jQuery(list).css('display', 'inline');
    } else {
        jQuery(list).css('border', '0px');
        jQuery(list).css('display', 'none');
        jQuery(list).value = "";
    }
}

function etcpf_googleDoFetchCategory_timed(service_name, partial_data) {
    if (!category_lookup_timer) {
        window.clearTimeout(category_lookup_timer);
    }

    category_lookup_timer = setTimeout(function () {
        etcpf_googleDoFetchCategory(service_name, partial_data)
    }, 100);
}

function etcpf_googleDoFetchCategory_timed_custom(service_name, partial_data) {
    if (!category_lookup_timer) {
        window.clearTimeout(category_lookup_timer);
    }

    category_lookup_timer = setTimeout(function () {
        etcpf_googleDoFetchCategory_1(service_name, partial_data)
    }, 100);
}

function etcpf_googleDoFetchLocalCategories() {
    var shopID = jQuery("#edtRapidCartShop").val();
    if (shopID == null)
        shopID = "";

    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            shop_id: shopID,
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdFetchLocalCategories,
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            etcpf_googleParseFetchLocalCategories(res)
        }
    });
}

function etcpf_doFetchLocalCategories_google() {
    var shopID = jQuery("#edtRapidCartShop").val();
    if (shopID == null)
        shopID = "";

    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            shop_id: shopID,
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdFetchLocalCategories_custom,
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            etcpf_googleParseFetchLocalCategories_1(res)
        }
    });
}

function etcpf_googleParseFetchLocalCategories_1(res) {
    localCategories_custom = jQuery.parseJSON(res);
    //chosen_merchant = jQuery("#selectFeedType").val();
    var html = '';
    html += '<select name="cpf_localcategories_filter" id="cpf_locacategories_filter"  style="width: 100%"><option value="">Select Category</option>';
    html += etcpf_googleGetLocalCategoryBranch_1(localCategories_custom.children, 0, chosen_merchant);
    html += '</select>';
    jQuery("#cpf_localcategory_list").html(html);
}

//jQuery(".chosen-select").chosen();
function etcpf_googleGetLocalCategoryBranch_1(branch, gap, chosen_merchant) {
    // var result = '';
    var select_html = '';
    var span = '<span style="width: ' + gap + 'px; display: inline-block;">&nbsp;</span>';
    select_html += '';
    for (var i = 0; i < branch.length; i++) {
        select_html += '' + span + '<option value="' + branch[i].id + '">' + branch[i].title + '</option>';
        select_html += etcpf_googleGetLocalCategoryBranch_1(branch[i].children, gap + 20, chosen_merchant);
    }
    return select_html;
    //return result;
}

function etcpf_googleGetLocalCategoryList(chosen_categories, array_category_list) {
    return etcpf_googleGetLocalCategoryBranch(localCategories.children, 0, chosen_categories, array_category_list);
}

function etcpf_googleDoUploadFeed(provider, service, userid) {

    jQuery('#feed-error-display2').html("Uploading feed...");
    var thisDate = new Date();
    feedIdentifier = thisDate.getTime();

    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            provider: provider,
            local_category: jQuery('#local_category').val(),
            remote_category: jQuery('#remote_category').val(),
            file_name: jQuery('#feed_filename').val(),
            feed_identifier: feedIdentifier,
            feed_id: feed_id,
            shop_id: shopID,
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdGetFeed,
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            etcpf_googleParseUploadFeedResults(res, provider)
        }
    });
    feedFetchTimer = window.setInterval(function () {
        updateUploadFeedStatus()
    }, 500);
}

function etcpf_clearmessagesdiv() {
    jQuery('#feed-error-display').html('');
    jQuery('#feed-error-report').html('');
}

function etcpf_googledoGetFeed(provider, btn, regenerate = false) {
    var localCategoryValue = jQuery('#local_category').val();
    var remoteCategoryValue = jQuery('#remote_category').val();
    var fileName = jQuery('#feed_filename_default').val();
    var shipping_template_id = jQuery('#shipping-template-id option:selected').val();
	var selectedOption = jQuery('#shipping-template-id option:selected');
	var optionText = selectedOption.text();
	const variationProfileSelect = document.getElementById('variation-profile-id');
	const checkVariationProfileinWoo = document.getElementById('no-profile-message');
	const checkVariationProfile = document.getElementById('variation-upload-type');
	var variationUploadType = jQuery('#variation-upload-type').find('option:selected').val();
	const checkValidMessage = document.getElementById('feed-error-display');
	var productionPartnerLink = document.getElementById('production-partner-btn');
	var productionPartnerCreateText = document.getElementById("new-production-partner-text");
    // Processing profile select (default feed)
    var processingProfileSelect = document.getElementById('processing-profile-id');
	const selectedValues = getSelectedOptionIds();
	const verifyIfProductionPartnerIsSelected = validateProductionPartnerSelection();
	if( checkValidMessage.style.display = "none"){
		checkValidMessage.style.display = "block";
	}
	if(productionPartnerLink || productionPartnerCreateText){
		jQuery('#feed-error-display').html("You must have atleast one Production Partner to create a listings. Please select production partner and proceed.");
		return;
	}
	if(!verifyIfProductionPartnerIsSelected){
		jQuery('#feed-error-display').html("Please select production partner to proceed");
		return;
	}

    if (!localCategoryValue) {
        // Display an error message and return
        jQuery('#feed-error-display').html("Please select your WooCommerce Categories!!");
        return;
    }

    if (!remoteCategoryValue && remoteCategoryValue === '') {
        // Display an error message and return
        jQuery('#feed-error-display').html("Please select your Etsy Categories!!");
        return;
    }

    if ( !fileName ){
        // Display an error message and return
        jQuery('#feed-error-display').html("Please enter the name of the feed");
        return;
    }
    if ( !shipping_template_id ) {
        jQuery('#feed-error-display').html("Please select a shipping template.");
        return;
    }
    // Require processing profile when list exists
    if (processingProfileSelect) {
        var processingProfileId = jQuery('#processing-profile-id option:selected').val();
        console.log(processingProfileId);
        if (!processingProfileId) {
            jQuery('#feed-error-display').html('Please select a processing profile.');
            return;
        }
    } else {
        jQuery('#feed-error-display').html('Please fetch processing profiles from Etsy first.');
        return;
    }

	if(!variationProfileSelect.value){
		jQuery('#feed-error-display').html("Please select any of the upload type");
        return;
	}
	if (checkVariationProfile){
		if(checkVariationProfile.value == 0 && variationProfileSelect.value === "single" ){
			jQuery('#feed-error-display').html("Please select variation profile to proceed");
			return;
		}
	}
	if(checkVariationProfileinWoo && variationProfileSelect.value === "single"){
		jQuery('#feed-error-display').html("Please create variation profile to proceed");
		return;
	}
	// if ( ! (optionText.includes("(calculated)") || optionText.includes("(manual)") ) ) {
	// 	jQuery('#feed-error-display').html("Please refresh the Shipping Profile before proceeding. Go to <a href='admin.php?page=etsy-export-feed-shipping'>Shipping Configurations.</a>");
	// 	return;
	// }

    jQuery('#feed-message-display').html("Generating feed...");
    etcpf_clearmessagesdiv();
    var thisDate = new Date();
    feedIdentifier = thisDate.getTime();

    var shopID = jQuery("#edtRapidCartShop").val();
    if (shopID == null)
        shopID = "";
    if (regenerate == true)
        feed_id = jQuery('#feedidinput').val();

    jQuery('#ajax-loader-cat-import').show();

    var category_path = jQuery('#etsy-category-path').val();
    var full_taxonomy_path = jQuery('#etsy-taxonomy-path').val();
	const ajaxData = {
		provider: provider,
		local_category: localCategoryValue,
		remote_category: remoteCategoryValue,
		remote_category_id: jQuery('#remote_category_id').val(),
		category_path: category_path,
		full_taxonomy_path: full_taxonomy_path,
		file_name: jQuery('#feed_filename_default').val(),
		feed_identifier: feedIdentifier,
		feed_id: feed_id,
		regenerate: regenerate,
		shop_id: shopID,
		feed_type: 0,
		shipping_template_id: jQuery('#shipping-template-id option:selected').val(),
		variationProfileName: variationProfileSelect.value,
		variationUploadType: variationUploadType,
		action: 'exportfeed_etsy',
		feedpath: ETCPF.cmdGetFeed,
		security: ETCPF.ETCPF_nonce
	};
    // Add selected processing profile id if present
    if (processingProfileSelect && processingProfileSelect.options && processingProfileSelect.options.length > 0) {
        ajaxData.processingProfileId = jQuery('#processing-profile-id option:selected').val();
    }
	if (verifyIfProductionPartnerIsSelected) {
		ajaxData.productionPartners = selectedValues;
	}

	jQuery.ajax({
		type: "post",
		url: ajaxurl,
		data: ajaxData, // Include ajaxData object
		success: function (res) {
			etcpf_googleParseGetFeedResults(res, btn);
			jQuery('#ajax-loader-cat-import').hide();
		}
	});
	
	feedFetchTimer = window.setInterval(function () {
		etcpf_updateGetGoogleFeedStatus()
	}, 500);
}
function etcpf_reconnect_shop() {
    // Show loading spinner
    const spinner = document.querySelector('.spinner-border');
    const button = spinner.parentElement;
    spinner.style.display = 'inline-block';
    button.disabled = true;

    // Get only query parameters from current URL
    const queryParams = window.location.search.substring(1); // Remove the leading '?'
    console.log(queryParams);

    // Make AJAX call to get reconnection URL
    jQuery.ajax({
        url: ajaxurl,
        type: 'POST',
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyReconnectShop,
            security: ETCPF.ETCPF_nonce,
            return_url: queryParams,
            cmd: 'reconnectShop'
        },
        success: function(response) {
            console.log(response);
            console.log(response.url);
            if (response.url) {
                console.log(response.url);
                location.href = response.url;
            } else {
                alert('Failed to generate reconnection URL. Please try again.');
                spinner.style.display = 'none';
                button.disabled = false;
            }
        },
        error: function() {
            alert('Failed to generate reconnection URL. Please try again.');
            spinner.style.display = 'none';
            button.disabled = false;
        }
    });
}
function etcpf_doReverseSync(is_disconnected, type) {
    if (is_disconnected == true) {
        alert('Please connect your shop before initiating reverse sync!');
        return;
    }
	let loader = '';
    if (type != 'manual') {
        type = 'automatic';
		loader = `
			<div id="ajax-loader-cat-import">
				<div class="loader-animation">Syncing products from Etsy</div>
				<div id="loader-text"></div>
				<div id="results"></div>
			</div>
		`;
		jQuery('.etcpf_etsy_plugin_content').append(loader);

    }
    jQuery('#ajax-loader-cat-import').show();
    jQuery('#loader-text').html('Please wait while we sync the product details from Etsy to our plugin.');
	jQuery.ajax({
		url: ajaxurl,
		data: {
			action: 'exportfeed_etsy',
			feedpath: ETCPF.cmdEtsyReverseSync,
			security: ETCPF.ETCPF_nonce,
			type: type,
			cmd: 'reverseSync'
		},
		xhrFields: {
			onprogress: function(e) {
				if (e.currentTarget.responseText) {
					// Split the response text by newlines
					let responses = e.currentTarget.responseText.trim().split("\n");
	
					responses.forEach(function(response) {
						if (response) {
							try {
								let data = JSON.parse(response);
								if (data.state && data.count_by_state !== undefined) {
									// Capitalize the first letter of the state
									let stateName = data.state.charAt(0).toUpperCase() + data.state.slice(1);
									// Construct the message
									let message = stateName + ' Products: ' + data.success_count + '/' + data.count_by_state;
	
									// Check if there's already an entry for the current state
									let stateDiv = jQuery('#results div[data-state="' + data.state + '"]');
	
									if (stateDiv.length > 0) {
										// Update existing entry
										stateDiv.html(message);
									} else {
										// Append new entry
										jQuery('#results').append('<div data-state="' + data.state + '">' + message + '</div>');
									}
								} else if (data.message) {
									// Final message
									let summaryDiv = jQuery('#summary');
									if (summaryDiv.length > 0) {
										summaryDiv.html(data.message);
									} else {
										jQuery('#results').after('<div id="summary">' + data.message + '</div>');
									}
								}
							} catch (e) {
								console.error('Error parsing response:', response, e);
							}
						}
					});
				}
			},
			onload: function(e) {
				console.log('Load event:', e.currentTarget.responseText);
			}
		},
		success: function(res) {
			jQuery('#ajax-loader-cat-import').hide();
			try {
				res = res.trim();
				res = JSON.parse(res);
				if (res.message === 'Etsy API Daily rate limit reached') {
					alert('Etsy API: Exceeded Daily rate limit. Please contact us for further support!');
					return;
				}
			} catch (e) {
				console.error('Error parsing JSON:', e);
			}
			if(type === 'automatic'){
				window.location.href = 'admin.php?page=etsy-export-feed-upload&tab=imported_etsy';
			} else {
				window.location.reload();
			}
			if (typeof callback === 'function') {
				callback();
			}
		},
		error: function(err) {
			jQuery('#ajax-loader-cat-import').hide();
			console.error('Error:', err);
			if (typeof callback === 'function') {
				callback(err);
			}
		}
	});	
}

function etcpf_googleDoGetCustomFeed(provider, btn) {
    jQuery('#feed-error-display').html("Generating feed...");
    var thisDate = new Date();
    feedIdentifier = thisDate.getTime();
    //var remote_category = jQuery("input[name='cpf_1']").val();
    var shopID = jQuery("#edtRapidCartShop").val();
    if (shopID == null)
        shopID = "";
    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            provider: provider,
            feedLimit: jQuery("#cpf_feed_output_limit").val(),
            file_name: jQuery('#feed_filename').val(),
            feed_identifier: feedIdentifier,
            feed_id: feed_id,
            shop_id: shopID,
            feed_type: 1,
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdGetCustomFeed,
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            etcpf_googleParseGetFeedResults(res, btn)
        }
    });
    feedFetchTimer = window.setInterval(function () {
        etcpf_updateGetGoogleFeedStatus()
    }, 500);
}

function etcpf_googleDoSelectCategory_default(category, option, service_name) {
    var shopID = jQuery("#edtRapidCartShop").val();
    if (shopID == null)
        shopID = "";

    jQuery(category).parent().parent().find('#categoryDisplayText').val(category.innerHTML);
    //document.getElementById("categoryDisplayText").value = category.innerHTML;
    document.getElementById("remote_category").value = option;
    document.getElementById("categoryList").style.display = "none";
    document.getElementById("categoryList").style.border = "0px";
}


function etcpf_doSelectCategory_google(category, option, service_name) {
    var shopID = jQuery("#edtRapidCartShop").val();
    if (shopID == null)
        shopID = "";
    cat = category;
    jQuery(cat).parent().parent().find('.text_big').val(category.innerHTML);
    //jQuery(category).parent().siblings('.text_big').val(category.innerHTML);
    //jQuery(category).html(res);
    // document.getElementById("categoryDisplayText").value = category.innerHTML;
    document.getElementById("remote_category").value = option;
    jQuery(cat).parent().parent().find('.categoryList').css('display', 'none');
    jQuery(cat).parent().parent().find('.categoryList').css('display', 'none');

}

var matchedValuesArray = [];

function etcpf_googleDoSelectLocalCategory(id) {
	//Build a list of checked boxes
	var category_string = "";
	var category_ids = "";

	jQuery(".cbLocalCategory").on('change', function() {
		let anyChecked = jQuery(".cbLocalCategory:checked").length > 0;
		console.log(anyChecked);
		jQuery('#etcpfSaveLocalCategoryBtn').prop('disabled', !anyChecked);
	});

	jQuery(".cbLocalCategory").each(function () {
		let checkbox = jQuery(this);

		if (checkbox.is(':checked')) {
			let check = checkbox.closest(`#check-product-in-category${id}`).text(); // Use closest to find related element
			let match = check.match(/\((\d+)\)/);


			if (match && match[1]) {
				console.log('Matched Value:', match[1]);
				matchedValuesArray.push(match[1]);
			}

			category_string += checkbox.val() + ", ";
			category_ids += checkbox.attr('category') + ",";
		} else {
			let check = checkbox.closest(`#check-product-in-category${id}`).text(); // Use closest to find related element
			console.log(check);
			let match = check.match(/\((\d+)\)/);
			if (match && match[1]) {
				let indexToRemove = matchedValuesArray.indexOf(match[1]);
				if (indexToRemove !== -1) {
					matchedValuesArray.splice(indexToRemove, 1);
				}
			}
		}
	});


	//Trim the trailing commas
	category_ids = category_ids.substring(0, category_ids.length - 1);
	category_string = category_string.substring(0, category_string.length - 2);
	console.log(category_string);

	jQuery('#etcpfSaveLocalCategoryBtn').on('click', function () {
		etcpf_save_local_category(category_ids, category_string)
		if (jQuery('#feed-error-display').html() === "Please select your WooCommerce Categories!!") {
			// If the error message is present, hide it
			jQuery('#feed-error-display').html("");
		}
		disable_create_feed = jQuery(".feed-right-row.button-section input");
		if(matchedValuesArray.length === 1 && matchedValuesArray[0] === '0'){
			jQuery('#feed-error-display').html("You have selected category which doesn't have any products. Please select category having some products in it.");
			disable_create_feed.prop('disabled', true);
		} else {
			jQuery('#feed-error-display').html("");
			disable_create_feed.prop('disabled', false);
		}
	});
	console.log(matchedValuesArray);
}

function getSelectedOptionIds() {
    const selectElement = document.querySelector('.production-basic-multiple');
    const selectedIds = selectElement ? Array.from(selectElement.selectedOptions).map(option => option.value) : [];
    return selectedIds.join(','); // Join the IDs with commas
}
function validateProductionPartnerSelection() {
    const selectElement = document.querySelector('.production-basic-multiple');
    if (selectElement) {
        const selectedIds = getSelectedOptionIds();
        if (selectedIds.length === 0) {
            return false;
        }
    }
    return true; // Allow form submission
}
function etcpf_doGoogleFeed(chosen_merchant) {
    jQuery('#ajax-loader-cat-import').show();
    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            feedtype: chosen_merchant,
            feedpath: ETCPF.cmdSelectFeed,
            action: 'exportfeed_etsy',
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            etcpf_googleParseSelectFeedChange(res, chosen_merchant);
            etcpf_doFetchLocalCategories_google();
            jQuery('#ajax-loader-cat-import').hide();
        }
    });
}


function etcpf_googleDoUpdateAllFeeds() {

    /**
     * in Joomla, this message is hidden, so unhide
     * jQuery('#update-message').css({"display": "block"});
     * */
    let etcpf_manage_table_body = jQuery("#etcpf_manage_table_originals");
    let countfeed = etcpf_manage_table_body.find('input:checked').length;

    if (countfeed <= 0) {
        alert("Please select at least one feed to update. Thanks");
        return false;
    }

    jQuery('#ajax-loader-cat-import').show();

    /** This is done in loader itself
     * jQuery('#update-message').html("Updating feeds...").css({"display": "block"});
     * */


    /**
     * @etcpf_updateAllFeeds
     * This is new method to obtain the funcationality we seek
     * Updates the feeds in interval fashion
     * Once all selected feeds gets updated, returns true
     *
     */

    etcpf_updateAllFeeds();
    return true;


    /**
     * @INFO: This functionality is handeled by above code snippet itself
     *        Incase of need we can use it later on

     if (countfeed > 0) {
            if (countfeed == 1) {
                var feed = 'feed';
            } else {
                feed = 'selected feeds';
            }
            $html = "Updating " + feed + ", please wait ...";
            jQuery('.update-message').html($html);
            feedcount = countfeed;
        } else {
            $html = "Updating all feeds. Please wait ...";
            jQuery('.update-message').html($html);
            feedcount = etcpf_manage_table_body.find('tr').length;
        }
     var feed_id = [];
     etcpf_manage_table_body.find('input:checkbox').each(function (i, data) {
            if (this.checked) {
                var checked_feed_id = jQuery(this).parent().parent().find('.cpf_hidden_feed_id').val();
                console.log(typeof checked_feed_id)
                if (typeof checked_feed_id !== 'undefined')
                    feed_id.push(checked_feed_id);
            }
        });
     console.log(feed_id);
     jQuery.ajax({
            type: "post",
            url: ajaxurl,
            // data: "",
            data: {
                action: 'exportfeed_etsy',
                feedpath: ETCPF.cmdUpdateAllFeeds,
                security: ETCPF.ETCPF_nonce,
                feed_id: feed_id
            },
            success: function (res) {
                jQuery('#update-message').html(res);
            }
        });

     **/

}

function etcpf_check_all_feeds(selector) {
    let checked = jQuery("#etcpf_select_all_feed").is(':checked');
    let tbody = jQuery("#etcpf_manage_table_originals");
    if (checked === true) {
        tbody.find("input[type=checkbox]").prop('checked', true);
    } else {
        tbody.find("input[type=checkbox]").prop('checked', false);
    }
}

function etcpf_googleDoUpdateSetting(source, settingName, feed_id) {
	//Note: Value must always come last...
	//and &amp after value will be absorbed into value
	jQuery('#updateSettingMsg').html('Updating...');
	var parentDiv = jQuery("#" + source).parent();
	var checkbox = parentDiv.find('div label input[type=checkbox]');
	var isChecked = checkbox.prop('checked');
	if (feed_id) {
		 unique_setting = '&feedid=' + feed_id;
	} else {
		unique_setting = '';
	}
	var shopID = jQuery("#edtRapidCartShop").val();
	jQuery.ajax({
		type: "post",
		url: ajaxurl,
		data: 'action=exportfeed_etsy&feedpath=' + ETCPF.cmdUpdateSetting + "&security=" + ETCPF.ETCPF_nonce + "&setting=" + settingName + unique_setting + "&shop_id=" + shopID + "&value=" + jQuery("#" + source).val(),
		success: function (res) {
			jQuery("#set_interval_time").html(jQuery("#selectDelay option:selected").html());
			etcpf_googleParseUpdateMessage(res);
		}
	});
 } 

function etcpf_googleParseUpdateMessage(res) {
    jQuery('#updateSettingMessage').html(res);
    jQuery('#updateSettingMsg').html(res);
}


function etcpf_googledoCustomFeedSetting(source) {
    //Note: Value must always come last...
    //and &amp after value will be absorbed into value
    var feed_body = jQuery("#cpf_custom_feed_config_body");
    var cpf_merchant_attr = [];
    var cpf_feed_prefix = [];
    var cpf_feed_suffix = [];
    var cpf_feed_type = [];
    var cpf_feed_value_default = [];
    var cpf_feed_value_custom = [];

    jQuery(feed_body).find(".cpf_merchantAttributes").each(function (i, data) {
        cpf_merchant_attr.push(jQuery(data).val());
    });
    jQuery(feed_body).find(".cpf_prefix").each(function (i, data) {
        cpf_feed_prefix.push(jQuery(data).val());
    });

    jQuery(feed_body).find(".cpf_suffix").each(function (i, data) {
        cpf_feed_suffix.push(jQuery(data).val());
    });
    jQuery(feed_body).find(".cpf_change_type").each(function (i, data) {
        cpf_feed_type.push(jQuery(data).val());
    });
    var attr_html = jQuery("#cpf-sort_config").find(".attribute_select");
    var attr_custom = jQuery("#cpf-sort_config").find(".cpf_custom_value_attr");

    jQuery(attr_html).each(function (i, data) {
        cpf_feed_value_default.push(jQuery(data).val());
    });

    jQuery(attr_custom).each(function (i, data) {
        cpf_feed_value_custom.push(jQuery(data).val());
    });


    var shopID = jQuery("#edtRapidCartShop").val();
    s = source;
    var settingName = jQuery(source).parent().find("input[name='cpf_custom_merchant_type']").val();
    var feedLimit = jQuery("#cpf_feed_output_limit").val();
    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdUpdateFeedConfig,
            security: ETCPF.ETCPF_nonce,
            setting: settingName,
            feedLimit: feedLimit,
            shop_id: shopID,
            cpf_merchant_attr: cpf_merchant_attr,
            cpf_feed_prefix: cpf_feed_prefix,
            cpf_feed_suffix: cpf_feed_suffix,
            cpf_feed_type: cpf_feed_type,
            cpf_feed_value_default: cpf_feed_value_default,
            cpf_feed_value_custom: cpf_feed_value_custom
        },
        success: function (res) {
            etcpf_googleParseUpdateSetting(res)
        }
    });
}
jQuery(document).on('input', '#categorySearchBar', function() {
    var searchQuery = this.value.toLowerCase();
    var categories = jQuery('.categoryListLocal .category-item');

    categories.each(function() {
        var categoryTitle = jQuery(this).find('span').text().toLowerCase();
        if (categoryTitle.includes(searchQuery)) {
            jQuery(this).show();
        } else {
            jQuery(this).hide();
        }
    });
});

function etcpf_googleGetLocalCategoryBranch(branch, gap, chosen_categories, array_category_list) {
    let uploaded_badge = '';
    var values = array_category_list.map(function(innerArray) {
        return innerArray[1];
    });
    var result = '';
    let span = '<span style="width: ' + gap + 'px; display: inline-block;">&nbsp;</span>';
    for (let i = 0; i < branch.length; i++) {
        uploaded_badge = '';
        checkedState = '';
        disabledAttribute = '';
        if (jQuery.inArray(branch[i].id, chosen_categories) > -1){
            checkedState = ' checked="true"';
            already_checked = true;
            if(jQuery.inArray(branch[i].id, values) > -1 ){
                var disabledAttribute = checkedState === '' ? '' : ' disabled="true"';
                uploaded_badge = '<span style="background-color: #d2e3d2; color: #a7ffa7; padding: 2px 10px; border-radius: 15px; margin-top:5px; margin-left:10px; display:inline-block;">Uploaded</span>';
            } else {
                disabledAttribute= '';
                uploaded_badge = '';
            }
        } else if(jQuery.inArray(branch[i].id, values) > -1 ){
            checkedState = 'disabled';
            var disabledAttribute = checkedState === '' ? '' : ' disabled="true"';
            uploaded_badge = '<span style="background-color: #a7ffa7; color: #032908cf; padding: 2px 10px; border-radius: 15px; margin-top:5px; margin-left:10px; display:inline-block;">Uploaded</span>';
        } else {
            checkedState = '';
            uploaded_badge='';
            disabledAttribute = '';
        }
		result += '<div class="category-item" style="padding:10px 5px; margin-bottom:8px; border-bottom: 1px solid #ddd; display:flex; align-items:center; justify-content:space-between;" id="check-product-in-category'+ branch[i].id +'">' + 
			'<div style="display:flex; align-items:center;">' + 
				span + 
				'<input type="checkbox" class="cbLocalCategory" id="cbLocalCategory' + branch[i].id + 
				'" value="' + branch[i].title + 
				'" onclick="etcpf_googleDoSelectLocalCategory(' + branch[i].id + ')" category="' + branch[i].id + '"' + 
				checkedState + disabledAttribute + ' style="margin-right: 10px;" />' + 
				'<span style="font-size: 16px;">' + branch[i].title + ' (' + branch[i].tally + ')</span>' + 
			'</div>' +
			uploaded_badge + 
		'</div>';

        result += etcpf_googleGetLocalCategoryBranch(branch[i].children, gap + 20, chosen_categories, array_category_list);
    }
    return result;
}

function etcpf_googleGetLocalCategoryList(chosen_categories, array_category_list) {
    return etcpf_googleGetLocalCategoryBranch(localCategories.children, 0, chosen_categories, array_category_list);
}

/*function googleGeteBayCategoryList() {
    var html;
    var cmdFetcheBayCategory = 'core/ajax/wp/fetch_etcpf_category.php';
    var loading = document.getElementById('loading-gif');
    jQuery.ajax({
        type: "post",
        url: feedajaxhost + cmdFetcheBayCategory,
        data: {service_name: 'etcpfSeller'},
        dataType: "html",
        success: function (res) {
            jQuery("#loading-gif").css('display', 'none');
            document.getElementById('eBayCategoryList').innerHTML = res;
        },
        error: function () {
            html += '<div class="error">No Category Found.</div>'
        }
    });
    return html;

}*/

/*function googleFetchChildCategory(parent_id, selector) {
    if (jQuery(selector).hasClass('active')) {
        jQuery("#child-" + parent_id).css('display', 'none');
        jQuery(selector).removeClass("dashicons dashicons-arrow-down-alt2");
        jQuery(selector).addClass("dashicons dashicons-arrow-right-alt2");
        jQuery(selector).removeClass('active');
        return;
    }

    jQuery(selector).addClass('active');
    var html;
    var cmdFetcheBayCategory = 'core/ajax/wp/fetch_etcpf_category.php';
    var result = '';
    jQuery.ajax({
        type: "post",
        url: feedajaxhost + cmdFetcheBayCategory,
        data: {service_name: 'etcpfSeller', parent_id: parent_id},
        dataType: "html",
        success: function (res) {
            if (jQuery(selector).hasClass('active')) {
                jQuery(selector).removeClass("dashicons-arrow-right-alt2");
                jQuery(selector).addClass("dashicons dashicons-arrow-down-alt2");
            }
            jQuery("#child-" + parent_id).css('display', 'block');
            document.getElementById('child-' + parent_id).innerHTML = res;
        },
        error: function () {
            html += '<div class="error">No Category Found.</div>'
        }
    });

    return html;
}*/

/*function doSelecteBayCategories(id) {
    var selectCategory = document.getElementById('hiddenCategoryName-' + id).value;
    selectCategory = selectCategory.split(':');
    selectCategory = selectCategory.join(">");
    document.getElementById('categoryDisplayText').value = selectCategory;
    document.getElementById('categoryDisplayText').innerHTML = selectCategory;
    document.getElementById('remote_category').value = selectCategory + ':' + id;
    document.getElementById('remote_category_id').value = id;
    parent.jQuery.etcpf_colorbox.close();

}*/

/*function searsPostByRestAPI() {
    jQuery.ajax({
        type: "post",
        url: feedajaxhost + cmdSearsPostByRestAPI,
        data: {username: jQuery("#edtUsername").val(), password: jQuery("#edtPassword").val()},
        success: function (res) {
            searsPostByRestAPIResults(res)
        }
    });
}*/

/*function searsPostByRestAPIResults(res) {

}*/

function etcpf_setGoogleAttributeOption(service_name, attribute, select_index) {
    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: "service_name=" + service_name + "&attribute=" + attribute + '&mapto=' + jQuery('#attribute_select' + select_index).val() + "&action=exportfeed_etsy&feedpath=" + ETCPF.cmdSetAttributeOption,
        success: function (res) {
            console.log(res);
        }
    });
}

function etcpf_setGoogleAttributeOptionV2(sender) {
    var service_name = jQuery(sender).attr('service_name');
    var attribute_name = jQuery(sender).val();
    var mapto = jQuery(sender).attr('mapto');
    var shopID = jQuery("#edtRapidCartShop").val();
    if (shopID == null)
        shopID = "";
    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            service_name: service_name,
            attribute: attribute_name,
            mapto: mapto, shop_id: shopID,
            feedpath: ETCPF.cmdSetAttributeUserMap,
            action: 'exportfeed_etsy',
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            console.log(res);
        }
    });
}

function ETCPF_erase_confirmation(res) {
    alert("Attribute Mappings Cleared"); //Dropped message and just reloaded instead
    if (document.getElementById("selectFeedType") == null)
        jQuery(".attribute_select").val("");
    else
        etcpf_doGoogleFeed("Etsy");
}

function etcpf_showGLocalCategories(provider, category_list) {
	if (typeof category_list === 'object' && category_list !== null) {
		array_category_list = Object.entries(category_list);
	} else {
		array_category_list = [];
	}
    provider = chosen_merchant;
    chosen_categories = jQuery("#local_category").val();
    chosen_categories = chosen_categories.split(",");

    // Show the loader
    var loaderHTML = '<div class="loading-overlay"><div class="loading-spinner">' + getSvgLoaderHTML(64) + '</div></div>';
    jQuery.etcpf_colorbox({
		html: loaderHTML,
		close: '<div class="custom-close-icon"></div>' // Use the custom close icon
	});
    jQuery('#etcpf_cboxClose').hide();

    jQuery.ajax({
        url: ajaxurl,
        type: "GET",
        data: {
            provider: provider,
            chosen_categories: chosen_categories,
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdFetchLocalCategories,
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            // Replace the content of the colorbox with the fetched category tree.
			jQuery('#etcpf_cboxClose').show();
			
			jQuery.etcpf_colorbox({
				html: "<div class='categoryListLocalFrame'>" +
						"<h1 style='margin-left: 20px; padding-bottom: 20px;'>WooCommerce Categories</h1>" +
						"<input type='text' id='categorySearchBar' placeholder='Search WooCommerce Categories...'/>" +
						"<div class='categoryListLocal'>" + etcpf_googleGetLocalCategoryList(chosen_categories, array_category_list) + "</div>" +
						"<button class='button-primary' id='etcpfSaveLocalCategoryBtn' disabled>Save</button>" +
					  "</div>",
				close: '<div class="custom-close-icon"></div>' // Use the custom close icon.
			});
		},
        error: function () {
            alert('Error loading categories');
        },
        complete: function () {
            // Hide the loader after the categories are loaded
            jQuery('.loading-spinner').remove();
        }
    });
}

function etcpf_save_local_category(category_ids, category_string) {
    jQuery("#local_category").val(category_ids);
    jQuery("#local_category_display").val(category_string);
    jQuery('#etcpf_cboxClose').click();
}

// Function to generate SVG loader HTML
function getSvgLoaderHTML(size = 100) {
    return`
    <div class="loading-overlay">
        <div class="loading-spinner" style="height: 400px; width: 586px; text-align:center; display:flex; align-items: center;">
            <svg width="${size}" height="${size}" stroke="#000" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <style>.spinner_V8m1{transform-origin:center;animation:spinner_zKoa 2s linear infinite}.spinner_V8m1 circle{stroke-linecap:round;animation:spinner_YpZS 1.5s ease-in-out infinite}@keyframes spinner_zKoa{100%{transform:rotate(360deg)}}@keyframes spinner_YpZS{0%{stroke-dasharray:0 150;stroke-dashoffset:0}47.5%{stroke-dasharray:42 150;stroke-dashoffset:-16}95%,100%{stroke-dasharray:42 150;stroke-dashoffset:-59}}</style>
                <g class="spinner_V8m1">
                    <circle cx="12" cy="12" r="9.5" fill="none" stroke-width="3"></circle>
                </g>
            </svg>
        </div>
    </div>
`;
}


function etcpf_toggleGAdvancedDialog() {
    toggleButton = document.getElementById("toggleAdvancedSettingsButton");
    if (jQuery(toggleButton).val() == 'Open Advanced Commands') {
        toggleButton.value = "Close Advance Command";
        document.getElementById("feed-advanced").style.display = "inline";
        jQuery('#feed-advanced-text').css('border-color', "#D0D");
    } else {
        toggleButton.value = "Open Advanced Commands";
        document.getElementById("feed-advanced").style.display = "none";
    }
}

function etcpf_toggleGAdvancedDialogDeafult() {
    toggleButton = document.getElementById("toggleAdvancedSettingsButtonDefault");
    if (jQuery(toggleButton).val() == 'Open Advance Command Option') {
        toggleButton.value = "Close Advance Command Option";
        document.getElementById("feed-advanced-default").style.display = "inline";
    } else {
        toggleButton.value = "Open Advance Command Option";
        document.getElementById("feed-advanced-default").style.display = "none";
    }
}

function etcpf_toggleGOptionalAttributes() {
    toggleButton = document.getElementById("etcpf_toggleGOptionalAttributes");

    if (toggleButton.innerHTML.indexOf("h") > 0) {
        //Open the dialog
        toggleButton.innerHTML = "[Hide] Additional Attributes";
        document.getElementById("optional-attributes").style.display = "inline-block";
    } else {
        //Close the dialog
        toggleButton.innerHTML = "[Show] Additional Attributes";
        document.getElementById("optional-attributes").style.display = "none";
    }
}//etcpf_toggleGOptionalAttributes

function etcpf_toggleGRequiredAttributes() {
    toggleButton = document.getElementById("toggleRequiredAttributes");

    if (toggleButton.innerHTML.indexOf("h") > 0) {
        //Open the dialog
        toggleButton.innerHTML = "[Hide] Required Attributes";
        document.getElementById("required-attributes").style.display = "inline-block";
    } else {
        //Close the dialog
        toggleButton.innerHTML = "[Show] required Attributes";
        document.getElementById("required-attributes").style.display = "none";
    }
    /*toggleButton = document.getElementById("required-attributes");

    if (toggleButton.style.display == "none") {
        //Open the dialog
        document.getElementById("required-attributes").style.display = "inline";
    } else {
        //Close the dialog
        document.getElementById("required-attributes").style.display = "none";
    }*/
}//etcpf_toggleGRequiredAttributes
function etcpf_updateGetGoogleFeedStatus() {
    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: "feed_identifier=" + feedIdentifier + "&feedpath=" + ETCPF.cmdGetFeedStatus + "&action=exportfeed_etsy&security=" + ETCPF.ETCPF_nonce,
        success: function (res) {
            etcpf_googleParseGetFeedStatus(res)
        }
    });
}

function etcpf_googleSaveTocustomTable(feed_id) {
    jQuery.ajax({
        type: "POST",
        url: ajaxurl,
        data: {
            feed_id: feed_id,
            feedpath: ETCPF.cmdFetchProductAjax,
            action: 'exportfeed_etsy',
            cmd: 'saveEdit',
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            console.log('here');
        }
    });
}

function etcpf_cpf_remove_feed(row) {
    if (confirm("Are you sure you want to deleted this feed?")) {
        t = row;
        jQuery(t).parent().find('.spinner').css('visibility', 'visible');
        var product_id = jQuery(t).parent().parent().find(".cpf_feed_id_hidden").html();
        jQuery.ajax({
            type: 'POST',
            url: ajaxurl,
            data: {
                id: product_id,
                action: 'exportfeed_etsy',
                feedpath: ETCPF.cmdFetchProductAjax,
                cmd: 'delR',
                security: ETCPF.ETCPF_nonce
            },
            success: function (res) {
                jQuery(t).parent().find('.spinner').css('visibility', 'hidden');
                googleShowSelectedProductTables();
            }
        });
    } else {
        return;
    }
}

function etcpf_cpf_remove_feed_parent(row) {
    if (confirm("Are you sure you want to deleted this feed?")) {
        t = row;
        jQuery(row).parent().find('.spinner').css('visibility', 'visible');
        var rows_number = jQuery("#cpf-the-list tr").length;
        var parent = jQuery(row).parent().parent();
        jQuery(parent).remove();
        if (rows_number == 1) {
            jQuery("#cpf-the-list").append('<tr id="cpf-no-products-search"><td colspan="5">No product search.</td></tr>');
        } else {
            return;
        }
    }

}

function etcpf_selectAllProducts(selector) {
    var checked = jQuery("#etcpf_select_all_checkbox").is(':checked');
    let SelectedProducts = JSON.parse(sessionStorage.getItem('Customfeedselectedproducts'));
    let MappedCategories = JSON.parse(sessionStorage.getItem('Customfeedcategorymap'));
    if (checked === true) {
		jQuery("#etcpf-the-list").find("input[type=checkbox]").prop('checked', true);
		jQuery('.form-table tbody').find('tr.parent-tr').each(function (index, row) {
			let parentCheckbox = jQuery(this).find('input[type=checkbox]');
			jQuery(this).addClass('checked-fcked-class-bg');
			let parentId = parentCheckbox.val();
			let childrensClass = parentCheckbox.data('child');
			let selectedproductcategory = jQuery('.parent-' + parentId).data('cat_slugs');
			let selectedCategoryName = jQuery('.parent-' + parentId).data('cat_name');
			// Add or update the category in MappedCategories
			if (!MappedCategories.categories.hasOwnProperty(selectedCategoryName)) {
				MappedCategories.categories[selectedCategoryName] = {
					'child_count': 0,
					'parent_count': 1,
					'remote_category': '',
					'has_parent': true,
					'category_id': selectedproductcategory
				};
			} else {
				// Increase count only if this parent was not previously selected
				if (!SelectedProducts.products.hasOwnProperty(parentId)) {
					MappedCategories.categories[selectedCategoryName].parent_count++;
				}
			}

			// Track and update child checkboxes
			let childrens = [];
			jQuery("." + childrensClass).find("input[type=checkbox]").each(function (index, data) {
				// Increase child count only if the checkbox is checked
				if (jQuery(data).is(':checked')) {
					jQuery('.' + childrensClass).addClass('checked-fcked-class-bg');
					childrens.push(jQuery(data).val());
					MappedCategories.categories[selectedCategoryName].child_count++;
				}
			});

			// Update or add the selected products
			SelectedProducts.products[parentId] = {'child': {'ids': childrens}};
		});
    } else {
        jQuery("#etcpf-the-list").find("input[type=checkbox]").removeAttr('checked');
        jQuery("#etcpf-the-list").find("input[type=checkbox]").attr('checked', false);
        jQuery('.form-table tbody').find('tr.parent-tr').each(function (index, row) {
            jQuery(this).removeClass('checked-fcked-class-bg');
            var selected = jQuery(this).find('input[type=checkbox]').attr('checked', false);
            selected.each(function (i, item) {
                let parentId = jQuery(this).val();
                let selectedproductcategory = jQuery('.parent-' + parentId).attr('data-cat_slugs');
				let selectedCategoryName = jQuery('.parent-' + parentId).data('cat_name');
                let childrensClass = jQuery(this).attr('data-child');
                jQuery('.' + childrensClass).removeClass('checked-fcked-class-bg');
                if (MappedCategories.categories.hasOwnProperty(selectedCategoryName)) {
                    MappedCategories.categories[selectedCategoryName].parent_count--;
                }
                if (MappedCategories.categories[selectedCategoryName].parent_count <= 0) {
                    delete MappedCategories.categories[selectedCategoryName];
                }
                delete SelectedProducts.products[parentId];
                /*======================================================================================================
                 *let childrensClass = jQuery(this).attr('data-child');
                childrens = [];
                jQuery("." + childrensClass).find("input[type=checkbox]").attr('checked', true).each(function (index, data) {
                    childrens.push(jQuery(data).val());
                });
                data.products[parentId] = {'child':{'ids':childrens}};
                ======================================================================================================*/
            })
        });
    }
    sessionStorage.setItem('Customfeedselectedproducts', JSON.stringify(SelectedProducts));
    sessionStorage.setItem('Customfeedcategorymap', JSON.stringify(MappedCategories));
	console.log('3' + MappedCategories)
    etcpf_manageHtmlForSelectedCategories(MappedCategories);
}


function etcpf_selectAllProducts_1(selector) {
    var checked = jQuery("#cpf_select_all_checkbox_1").attr('checked');
    if (checked == 'checked') {
        jQuery("#cpf-the-list_1").find("input[type=checkbox]").attr('checked', true);
    } else {
        jQuery("#cpf-the-list_1").find("input[type=checkbox]").removeAttr('checked');
    }
}

function etcpf_addRows(selector) {
    var tr_html = '';
    var categoryList = jQuery("#cpf_attrdropdownlist .cpf_default_attributes").html();
    var merchantList = jQuery("#cpf_merchantAttributes").html();
    jQuery(categoryList).find('.cpf_custom_value_span').remove();
    tr_html += '<tr>';
    tr_html += '<td style="text-align: center">' + merchantList + '</td>';
    tr_html += '<td style="text-align: center" ><select name="cpf_type " id="cpf_change_type" class="cpf_change_type" onchange="etcpf_cpf_changeType(this);"><option value="0">Attributes</option><option value="1">Custom Value</option></select></td>';
    tr_html += '<td style="text-align: center" class="cpf_value_td">' + categoryList;
    tr_html += '<span class="cpf_custom_value_span" style="display:none;"><input type="text"  class="cpf_custom_value_attr" name="cpf_custom_value" style="width:100%"/></span></td>';
    tr_html += '<td style="text-align: center"><input type="text" class="cpf_prefix" name="cpf_prefix" style="width:100%"/></td>';
    tr_html += '<td style="text-align: center"><input type="text" class="cpf_suffix" name="cpf_suffix" style="width:100%" /></td>';
    tr_html += '<td style="text-align: center"></td>';
    tr_html += '<td style="width: 5%;text-align: center"><span class="dashicons dashicons-plus" onclick="etcpf_addRows(this);" title="Add Rows"></span></td>';
    tr_html += '<td style="width: 5%;text-align: center"><span class="dashicons dashicons-trash" onclick="etcpf_removeRows(this);" title="Delete Rows"></span></td>';
    tr_html += '</tr>';
    jQuery("#cpf_custom_feed_config_body").append(tr_html);
}

function etcpf_removeRows(selector) {
    var tr_length = jQuery("#cpf_custom_feed_config_body tr").length;
    if (tr_length == 1) {
        jQuery("#cpf_custom_feed_config_body tr").find("span.dashicons-trash").removeAttr('onclick');
    }
    var parent = jQuery(selector).parent().parent();
    jQuery(parent).remove();
}

function etcpf_cpf_changeType(selector) {
    t = selector;
    if (selector.value == 1) {
        //jQuery(t).parent().parent().find(".attribute_select").removeAttr('selected');
        jQuery(t).parent().parent().find(".cpf_custom_value_span").show();
        jQuery(t).parent().parent().find(".cpf_custom_value_attr").focus();
        jQuery(t).parent().parent().find(".cpf_default_attributes").hide();
        jQuery(t).parent().parent().find(".attribute_select").hide();
    }
    if (selector.value == 0) {
        jQuery(t).parent().parent().find(".cpf_custom_value_span").hide();
        jQuery(t).parent().parent().find(".cpf_custom_value_attr").hide();
        jQuery(t).parent().parent().find(".cpf_default_attributes").show();
        jQuery(t).parent().parent().find(".attribute_select").show();
        jQuery(t).parent().parent().find(".attribute_select").focus();
    }
}

function etcpf_toggleFeedSettings() {
    var display = jQuery("#cpf_custom_feed_config").css('display');
    var event = jQuery("#cpf_feed_config_link");
    var advance_section = jQuery("#cpf_advance_section").css('display');
    var advance_section_button = jQuery("#cpf_advance_section_link");
    if (advance_section == 'block') {
        jQuery("#cpf_advance_section").slideUp();
        jQuery("#feed-advanced").slideUp();
        // jQuery("#bUpdateSetting").slideUp();
        jQuery(advance_section_button).attr('title', 'This will open Feed Customization section where you can customize your feed using Feed Customization.');
        jQuery(advance_section_button).val('Show Feed Customization Option');
        //jQuery('.loadcustomfeed').remove();
    }
    if (display == 'none') {
        jQuery("#cpf_feed_config_desc").slideDown();
        jQuery("#cpf_custom_feed_config").slideDown();
        jQuery(event).val('Hide Feed Config');
        jQuery(event).attr('title', 'Hide Feed Customization Option');

        //getCustomFeedConfig();
        /* var divPosition = jQuery("#cpf_custom_feed_config").offset();
         jQuery('#custom_feed_settingd').animate({scrollBottom: divPosition.top}, "slow");*/
    }
    if (display == 'block') {
        jQuery("#cpf_custom_feed_config").slideUp();
        jQuery("#cpf_feed_config_desc").slideUp();
        jQuery(event).attr('title', 'This will open feed config section below.You can provide suffix and prefix for the attribute to be included in feed.');
        jQuery(event).val('Show Feed Customization Option');
        //jQuery('.loadcustomfeed').remove();
    }
}

/*============================================ Custom Feed Initialized ================================================*/

function etcpf_getCustomProductsTab() {

}
jQuery(document).ready(function () {
    jQuery('#etcpf_sku_filter').on('input', function () {
        console.log("Keyup event fired");
    });
});
jQuery(document).ready(function () {
	// Debouncing function
	function debounce(func, wait) {
		let timeout;
		return function () {
			let context = this;
			let args = arguments;
			clearTimeout(timeout);
			timeout = setTimeout(function () {
				func.apply(context, args);
			}, wait);
		};
	}

	// Debounced search function
	function debouncedSearch() {
		etcpf_searchProduct(); // Call the search function
	}

	// Attach debounced function to the search input field
	jQuery('#etcpf_sku_filter').on('input', debounce(debouncedSearch, 400));
	jQuery('#etcpf_locacategories_filter').on('change', function () {
        etcpf_searchProduct();
    });

	// // Pagination controls
	// jQuery('#next-cbx-angle-custom-feed').on('click', function() {
	// 	etcpf_searchProduct('next', true);
	// });

	// jQuery('#prev-cbx-angle-custom-feed').on('click', function() {
	// 	etcpf_searchProduct('prev', true);
	// });

	// // Search button click
	// jQuery('#submit_data').on('click', function() {
	// 	etcpf_searchProduct();
	// });
});

function etcpf_searchProduct(action = null, loadmore = false) {
    //let SelectedProducts = sessionStorage.getItem('Customfeedselectedproducts');
    let SelectedProducts = JSON.parse(sessionStorage.getItem('Customfeedselectedproducts'));
    let MappedCategories = JSON.parse(sessionStorage.getItem('Customfeedcategorymap'));
    jQuery("#etcpf_select_all_checkbox").prop('checked', false);
    etcpf_sku_filter = jQuery('#etcpf_sku_filter').val();
    etcpf_localcategory_list = jQuery('#etcpf_locacategories_filter').val();
    etcpf_stock_list = jQuery('#etcpf_stock_filter').val();
    pagevalue = jQuery('#etcpf_page_hidden_page_item').val();
    if (loadmore == true && action == 'next') {
        pagevalue = parseInt(pagevalue) + 1;
        jQuery('#etcpf_page_hidden_page_item').val(pagevalue);
    } else if (loadmore == true && action == 'prev') {
        pagevalue = parseInt(pagevalue) - 1;
        jQuery('#etcpf_page_hidden_page_item').val(pagevalue);
    } else {
        jQuery('#etcpf_page_hidden_page_item').val(0);
        pagevalue = 0;
    }
    jQuery('#search-loader').show();
    jQuery.ajax({
        type: 'POST',
        url: ajaxurl,
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdSearchProduct,
            security: ETCPF.ETCPF_nonce,
            perform: 'searchProduct',
            params: {
                'keywords': etcpf_sku_filter,
                'category': etcpf_localcategory_list,
                'stockstatus': etcpf_stock_list,
                'page': pagevalue,
                'products': JSON.stringify(SelectedProducts.products)
            }
        },
        success: function (res) {
            if (res.data) {
                if (loadmore == false) {
                    jQuery('#etcpf-the-list').html(res.data.products);
                } else {
                    jQuery('#etcpf-the-list').html(res.data.products);
                }
                jQuery('.total-pages').html(res.data.pages);
				let allChecked = true;
				jQuery('.parent-product-checkbox').each(function() {
					// If any parent checkbox is not checked
					if (!jQuery(this).is(':checked')) {
						allChecked = false;  // Set to false if any checkbox is unchecked
					}
				});

                // Set "Select All" checkbox based on product selection
				if (allChecked) {
					jQuery("#etcpf_select_all_checkbox").prop('checked', true);
				} else {
					jQuery("#etcpf_select_all_checkbox").prop('checked', false);
				}
                if (action == 'prev') {
                    if (pagevalue + 1 >= (parseInt(res.data.pages))) {
                        jQuery('#next-cbx-angle-custom-feed').css({'pointer-events': 'none'});
						jQuery('#prev-cbx-angle-custom-feed-1').css({'pointer-events': 'none'});
                    } else if (pagevalue + 1 == 1) {
                        jQuery('#next-cbx-angle-custom-feed').removeAttr('style');
						jQuery('#next-cbx-angle-custom-feed-1').removeAttr('style');
						jQuery('#prev-cbx-angle-custom-feed').css({
							'pointer-events': 'none',
							'cursor': 'not-allowed',
							'opacity': '0.6',
							'color': '#999',
							'text-decoration': 'none'
						});
						jQuery('#prev-cbx-angle-custom-feed-1').css({
							'pointer-events': 'none',
							'cursor': 'not-allowed',
							'opacity': '0.6',
							'color': '#999',
							'text-decoration': 'none'
						});
                    } else {
                        jQuery('#next-cbx-angle-custom-feed').removeAttr('style');
						jQuery('#next-cbx-angle-custom-feed-1').removeAttr('style');
                    }
                    jQuery('#current-page-selector').val(parseInt(pagevalue) + 1);
					jQuery('#current-page-selector-1').val(parseInt(pagevalue) + 1);
                } else if (action == 'next') {
                    console.log('pagevalue:' + pagevalue + 'totalpages:' + res.data.pages);
                    jQuery('#prev-cbx-angle-custom-feed').removeAttr('style');
					jQuery('#prev-cbx-angle-custom-feed-1').removeAttr('style');
                    if (pagevalue + 1 >= res.data.pages) {
						jQuery('#next-cbx-angle-custom-feed').css({
							'pointer-events': 'none',
							'cursor': 'not-allowed',
							'opacity': '0.6',
							'color': '#999',
							'text-decoration': 'none'
						});
						jQuery('#next-cbx-angle-custom-feed-1').css({
							'pointer-events': 'none',
							'cursor': 'not-allowed',
							'opacity': '0.6',
							'color': '#999',
							'text-decoration': 'none'
						});
                    }
                    jQuery('#current-page-selector').val(parseInt(pagevalue) + 1);
					jQuery('#current-page-selector-1').val(parseInt(pagevalue) + 1);
                } else {
                    console.log('pagevalue:' + pagevalue + 'totalpages:' + res.data.pages);
                    if (pagevalue + 1 >= (parseInt(res.data.pages))) {
                        console.log('pagevalue is greater');
                        jQuery('#next-cbx-angle-custom-feed').css({'pointer-events': 'none'});
						jQuery('#next-cbx-angle-custom-feed-1').css({'pointer-events': 'none'});
                    } else if (pagevalue + 1 <= 1) {
                        jQuery('#prev-cbx-angle-custom-feed').css({'pointer-events': 'none'});
						jQuery('#prev-cbx-angle-custom-feed-1').css({'pointer-events': 'none'});
                        if (pagevalue + 1 < res.data.pages) {
                            jQuery('#next-cbx-angle-custom-feed').removeAttr('style');
							jQuery('#next-cbx-angle-custom-feed-1').removeAttr('style');
                        }
                    } else {
                        console.log('next should be clickable');
                        jQuery('#next-cbx-angle-custom-feed').removeAttr('style');
						jQuery('#next-cbx-angle-custom-feed-1').removeAttr('style');
                    }
                    jQuery('#current-page-selector').val(parseInt(pagevalue) + 1);
					jQuery('#current-page-selector-1').val(parseInt(pagevalue) + 1);
                }
                jQuery('#search-loader').hide();
            } else {
                console.log("Data should be in array from");
                jQuery('#search-loader').hide();
            }
        },
        error: function (res) {
            console.log('Error: ' + res);
            jQuery('#search-loader').hide();
        }
    });
}

jQuery(document).ready(function () {
	let SelectedProducts = {'products': {}};
    if (typeof SelectedProducts == 'undefined') {
        SelectedProducts = {'products': {}};
    }
    if (typeof MappedCategory == 'undefined') {
        MappedCategory = {'categories': {}};
    }
    /* _proto of custom product list */
    sessionStorage.setItem('Customfeedselectedproducts', JSON.stringify(SelectedProducts));
    sessionStorage.setItem('Customfeedcategorymap', JSON.stringify(MappedCategory));
    jQuery(document).on("click", '.parent-product-checkbox', function () {
		// Check if all child checkboxes are checked
		let allChecked = jQuery('.parent-product-checkbox').length === jQuery('.parent-product-checkbox:checked').length;

		// Set the "Select All" checkbox based on the state of all product checkboxes
		if(allChecked){
			jQuery("#etcpf_select_all_checkbox").prop('checked', allChecked);
		} else {
			jQuery("#etcpf_select_all_checkbox").prop('checked', allChecked);
		}
        jQuery('#feed-error-display').html('');
        jQuery('.etcpf-custom-category-mapping-loader').show();
        let SelectedProducts = JSON.parse(sessionStorage.getItem('Customfeedselectedproducts'));
        let MappedCategories = JSON.parse(sessionStorage.getItem('Customfeedcategorymap'));
        t = this;
        parentId = jQuery(this).val();
        currentClass = jQuery(this).closest('tr')[0].className;
        var childClass = jQuery(this).data('child');
        let selectedproductcategory = jQuery('.parent-' + parentId).data('cat_slugs');
		let selectedCategoryName = jQuery('.parent-' + parentId).data('cat_name');
        if (jQuery(this).is(':checked')) {
            if (!MappedCategories.categories.hasOwnProperty(selectedCategoryName)) {
                MappedCategories.categories[selectedCategoryName] = {
                    'child_count': 0,
                    'parent_count': 1,
                    'remote_category': '',
                    'has_parent': true,
					'category_id': selectedproductcategory,
                };
            } else {
                MappedCategories.categories[selectedCategoryName].parent_count++;
            }
            jQuery(this).closest('tr').addClass('checked-fcked-class-bg');
            jQuery('.' + childClass).addClass('checked-fcked-class-bg');
            childrens = [];
            var childClass = jQuery(this).data('child');
            jQuery("." + childClass).find("input[type=checkbox]").prop('checked', true).each(function (index, data) {
                if (jQuery(data).val()) {
                    childrens.push(jQuery(data).val());
                } else {
                    childrens.push(null);
                }
            });
            MappedCategories.categories[selectedCategoryName].child_count = parseInt(MappedCategories.categories[selectedCategoryName].child_count) + parseInt(childrens.length);
            SelectedProducts.products[parentId] = {'child': {'ids': childrens}};
        } else {
			console.log('else')
            MappedCategories.categories[selectedCategoryName].parent_count--;
            if (MappedCategories.categories[selectedCategoryName].parent_count <= 0) {
                delete MappedCategories.categories[selectedCategoryName];
            }
            jQuery(this).closest('tr').removeClass('checked-fcked-class-bg');
            jQuery('.' + childClass).removeClass('checked-fcked-class-bg');
            delete SelectedProducts.products[parentId];
            var temp = jQuery(this).closest('tr')[0].className.split(" ");
            var childClass = jQuery(this).data('child');

            /** jQuery(this).closest('tr').removeClass(temp[2]); */

            jQuery("." + childClass).find("input[type=checkbox]").prop('checked', false);

            /** jQuery("." + childClass).removeClass(temp[1]); */

        }
        list = SelectedProducts;
        sessionStorage.setItem('Customfeedselectedproducts', JSON.stringify(list));
        sessionStorage.setItem('Customfeedcategorymap', JSON.stringify(MappedCategories));
		console.log(MappedCategories);
		console.log('2')
        etcpf_manageHtmlForSelectedCategories(MappedCategories);
        jQuery('.etcpf-custom-category-mapping-loader').hide();
        return true;
    });

    jQuery(document).on("click", '.child-product-checkbox', function () {
        let SelectedProducts = JSON.parse(sessionStorage.getItem('Customfeedselectedproducts'));
        let MappedCategories = JSON.parse(sessionStorage.getItem('Customfeedcategorymap'));
        t = this;
        parentClass = jQuery(this).data('parent');
        let selectedproductcategory = jQuery('.' + parentClass).data('cat_slugs');
		let selectedProductcategoryName = jQuery('.' + parentClass).data('cat_name');
		console.log(selectedproductcategory, selectedProductcategoryName)
        var temp = parentClass.split('-');
        let parentId = temp[1];
        /**
         * If child is selected insert into session storage
         * */
        if (jQuery(this).is(':checked')) {
            /** Assigining multiple categories **/
            if (!MappedCategories.categories.hasOwnProperty(selectedProductcategoryName)) {
                MappedCategories.categories[selectedProductcategoryName] = {
                    'child_count': 1,
                    'parent_count': 0,
                    'remote_category': '',
                    'has_parent': true,
					'category_id': selectedproductcategory
                };
            } else {
                MappedCategories.categories[selectedProductcategoryName].child_count++;
            }
            jQuery('.' + parentClass).addClass('checked-fcked-class-bg');
            jQuery(this).closest('tr').addClass('checked-fcked-class-bg');
            jQuery("." + parentClass).find("input[type=checkbox]").prop('checked', true);
            if (SelectedProducts.products.hasOwnProperty(parentId)) {
                if (jQuery(this).val()) {
                    SelectedProducts.products[parentId].child.ids.push(jQuery(this).val());
                } else {
                    SelectedProducts.products[parentId].child.ids.push(null);
                }
            } else {
                MappedCategories.categories[selectedProductcategoryName].parent_count++;
                if (jQuery(this).val()) {
                    SelectedProducts.products[parentId] = {'child': {'ids': [jQuery(this).val()]}}
                } else {
                    SelectedProducts.products[parentId] = {'child': {'ids': [null]}}
                }
            }
        } else {
            MappedCategories.categories[selectedProductcategoryName].child_count--;
            /*if (MappedCategories.categories[selectedproductcategory].child_count <= 0 && MappedCategories.categories[selectedproductcategory].has_parent == true) {
                delete MappedCategories.categories[selectedproductcategory];
                console.log(MappedCategories);
            }*/
            /* If child is unselected remove from session storage */
            if (jQuery('.childof-' + parentId).find('input:checkbox:checked').length <= 0) {
                MappedCategories.categories[selectedProductcategoryName].parent_count--;
                if (MappedCategories.categories[selectedProductcategoryName].parent_count <= 0) {
                    delete MappedCategories.categories[selectedProductcategoryName];
                }
                jQuery('.' + parentClass).removeClass('checked-fcked-class-bg');
                jQuery(this).closest('tr').removeClass('checked-fcked-class-bg');
                jQuery("." + parentClass).find("input[type=checkbox]").attr('checked', false);
            } else {
                jQuery(this).closest('tr').removeClass('checked-fcked-class-bg');
            }
            if (SelectedProducts.products.hasOwnProperty(parentId)) {
                SelectedProducts.products[parentId].child.ids.pop(jQuery(this).val());
            } else {
                SelectedProducts.products[parentId] = {'child': {'ids': [jQuery(this).val()]}}
            }
        }
        list = SelectedProducts;
        sessionStorage.setItem('Customfeedselectedproducts', JSON.stringify(list));
        sessionStorage.setItem('Customfeedcategorymap', JSON.stringify(MappedCategories));
		console.log('3')
        etcpf_manageHtmlForSelectedCategories(MappedCategories);
        return true;
    });

    jQuery(document).on('click', '.assign-multiple-remote-category', function () {
        let localcategories = jQuery(this).attr('data-localcategories');
		let localCategoryId = jQuery(this).attr('id');
        jQuery(this).val("");
        etcpf_etsycustomcategoryselection('Etsy', 'default', localcategories, localCategoryId);
    });

});

function handleCategoryChange($element) {
	const categoryId = $element.attr('id');
	const categoryName = $element.attr('data-localcategories');
	const selectedData = $element.select2('data')[0];

	const paths = selectedData ? selectedData.paths : undefined;
	const taxonomyPath = selectedData ? selectedData.taxonomy_path : undefined;
	const selectedText = selectedData ? selectedData.text : '';

	$element.find('option:not(:selected)').remove();

	if (categoryId != null && categoryId !== "") {
		var selectedCategories = JSON.parse(sessionStorage.getItem('selectedCategories')) || {};
		var MappedCategories = JSON.parse(sessionStorage.getItem('Customfeedcategorymap')) || { categories: {} };

		if (!selectedCategories[categoryId]) {
			selectedCategories[categoryId] = {
				id: $element.val(),
				text: selectedText,
				paths: paths,
				taxonomy_path: taxonomyPath
			};
			sessionStorage.setItem('selectedCategories', JSON.stringify(selectedCategories));
		} else {
			MappedCategories['categories'][categoryName].remote_category = selectedCategories[categoryId].paths;
			MappedCategories['categories'][categoryName].taxonomy_path = selectedCategories[categoryId].taxonomy_path;
			MappedCategories['categories'][categoryName].showValue = selectedCategories[categoryId].id;
		}
	}
	if (paths !== undefined) {
		MappedCategories.categories[categoryName] = MappedCategories.categories[categoryName] || {};
		MappedCategories.categories[categoryName].remote_category = paths;
	}

	if (taxonomyPath !== undefined) {
		MappedCategories.categories[categoryName].taxonomy_path = taxonomyPath;
	}
	sessionStorage.setItem('Customfeedcategorymap', JSON.stringify(MappedCategories));
	console.log(JSON.stringify(MappedCategories));
	console.log(JSON.stringify(selectedCategories));
}
var selectedCategories = JSON.parse(sessionStorage.getItem('selectedCategories')) || {}; // Load from sessionStorage

var etcpf_manageHtmlForSelectedCategories = function (categories) {
	var selectedCategories = JSON.parse(sessionStorage.getItem('selectedCategories')) || {}; // Load from sessionStorage
	var MappedCategories = JSON.parse(sessionStorage.getItem('Customfeedcategorymap'));
    let html = '<tr><th>Shop Category</th><th>Assign Etsy Category</th><th>No. of products selected</th></tr>';

    jQuery.each(categories.categories, function (i, data) {
        // If the category was previously selected, use its text; otherwise, set default
		let remote_category = selectedCategories[data.category_id] 
		? selectedCategories[data.category_id].text 
		: (MappedCategories.categories[data.category_name] 
			? MappedCategories.categories[data.category_name].showValue 
			: "click to select Etsy category");
	
		let remote_id = selectedCategories[data.category_id]
		? selectedCategories[data.category_id].id
		: (MappedCategories.categories[data.category_name] 
			? MappedCategories.categories[data.category_name].showValue 
			: "");
        
        let localCategories = i.replace(/"/g, '&quot;');

        // Add row with category dropdown
        html += `<tr>
                    <td align="center"><li>${i}</li></td>
                    <td align="center">
                        <div class="category-dropdown">
                            <select class="production-basic-multiple1" id="${data.category_id}" 
                                    data-localcategories="${localCategories}" 
                                    placeholder="Select Etsy category">
                                <option value="${remote_id}">${remote_category}</option>
                            </select>
                        </div>
                    </td>
                    <td align="center">${parseInt(data.parent_count)} products selected from this category</td>
                 </tr>`;
    });

    jQuery('#etcpf-custom-category-mapping-lists').html(html);

    // Initialize Select2 dropdowns
    jQuery('.production-basic-multiple1').each(function () {
        const $this = jQuery(this);
        const categoryId = $this.attr('id');
		const categoryName = $this.attr('data-localcategories');

        // Initialize only if not already initialized
        if (!$this.data('select2')) {
            $this.select2({
                width: '100%',
                placeholder: 'Select Etsy category',
                allowClear: true,
                ajax: {
                    url: ajaxurl,
                    type: 'POST',
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            action: 'exportfeed_etsy',
                            feedpath: ETCPF.cmdFetchEtsyCategoriesList,
                            search: params.term,
                            perform: 'getCategory',
                            security: ETCPF.ETCPF_nonce
                        };
                    },
					// Modify processResults to add `paths` and `taxonomy_path` as `data-` attributes on each option
					processResults: function (data) {
						if (data.success) {
							return {
								results: data.data.map(item => ({
									id: `${item.name}:${item.taxonomy_id}`, // Ensure this ID format matches your logic
									text: item.formatted_title,
									paths: item.paths, // Directly add paths here
									taxonomy_path: item.full_path_taxonomy_ids
								}))
							};
						} else {
							console.error('Error fetching categories:', data.message);
							return { results: [] };
						}
					},
                    cache: true
                }
            });
        }

        // Set previously selected category after initialization
		if (selectedCategories[categoryId] && selectedCategories[categoryId].id) {
			$this.val(selectedCategories[categoryId].id);
			handleCategoryChange($this);
		} else if (MappedCategories && MappedCategories.categories[categoryName]) {
			$this.val(MappedCategories.categories[categoryName].showValue).trigger('change'); // Use the value directly from MappedCategories
		}
    });
	

	jQuery('.production-basic-multiple1').on('change customChange', function () {
		const $this = jQuery(this);
		const categoryId = $this.attr('id');
		const categoryName = $this.attr('data-localcategories');
		const selectedData = $this.select2('data')[0]; // Retrieve the selected data object
	
		// Retrieve the additional data from selectedData
		const paths = selectedData ? selectedData.paths : undefined;
		const taxonomyPath = selectedData ? selectedData.taxonomy_path : undefined;
		const selectedText = selectedData ? selectedData.text : '';
	
		// Remove any unselected options.
		$this.find('option:not(:selected)').remove();

		if (categoryId) {
			var selectedCategories = JSON.parse(sessionStorage.getItem('selectedCategories')) || {};
			selectedCategories[categoryId] = {
				id: $this.val(),
				text: selectedText,
				paths: paths,
				taxonomy_path: taxonomyPath
			};

			sessionStorage.setItem('selectedCategories', JSON.stringify(selectedCategories));
		}
		var MappedCategories = JSON.parse(sessionStorage.getItem('Customfeedcategorymap')) || { categories: {} };

		if (!MappedCategories.categories[categoryName]) {
			MappedCategories.categories[categoryName] = {}; // Ensure category object exists
		}

		if (paths !== undefined) {
			MappedCategories.categories[categoryName].remote_category = paths;
		}
		
		if (taxonomyPath !== undefined) {
			MappedCategories.categories[categoryName].taxonomy_path = taxonomyPath;
		}
		
		MappedCategories.categories[categoryName].showValue = $this.val();

		// Persist MappedCategories in sessionStorage
		sessionStorage.setItem('Customfeedcategorymap', JSON.stringify(MappedCategories));
		console.log("Updated MappedCategories:", MappedCategories);
	});
	

    return true;
};


/*=============================================== Custom Feed End ==================================================*/

function etcpf_toggleGAdvanceCommandSectionDefault(event) {
    var display = jQuery("#cpf_advance_section_default").css('display');
    if (display == 'none') {
        jQuery("#cpf_advance_section_default").slideDown();
        jQuery(event).val('Hide Feed Customization Option');
        jQuery(event).attr('title', 'Hide Feed Customization Option section');
    }
    if (display == 'block') {
        jQuery("#cpf_advance_section_default").slideUp();
        jQuery("#feed-advanced-default").slideUp();
        // jQuery("#bUpdateSetting").slideUp();
        jQuery(event).attr('title', 'This will open feed Feed Customization Option section where you can customize your feed using Feed Customization Option.');
        jQuery(event).val('Show Feed Customization Option section');
    }
}

function etcpf_showEtsyCategories(service_name, type) {
    if (type != 'default') {
        this_item = type;
    }
    chosen_categories = jQuery("#remote_category").val();

    var spinner = '<img class="etsy_fetch_category_spinner" src="' + ETCPF.plugins_url + '/images/ripple.gif" style="margin:0 200px;" />';
    jQuery.etcpf_colorbox({
        width: '600px',
        height: '420px',
		close: '<div class="custom-close-icon-etsy"></div>', // Use the custom close icon
        html: `
        <div class='categoryListRemoteFrame'>
            <div class='categoryListRemote'>
                <div class="categorylist">
                    <h1 id ="etsy-category-selection">Etsy Categories</h1> ${spinner}
                    <div id='etsy_list' style='display:none'>${etcpf_getEtsyCategoryList(chosen_categories)}
                    </div>
                </div>
                <div class="categorylist_button">
                    <button class='button-primary' style='display: none' id='etcpfSaveRemoteCategoryBtn' disabled>Save</button>
                </div>
            </div>
        </div>`
    });
}

var etcpf_etsycustomcategoryselection = function (service_name, type, localcategories, localCatId) {
    var spinner = '<img class="etsy_fetch_category_spinner" src="' + ETCPF.plugins_url + '/images/ripple.gif" style="margin:0 200px;" />';
    jQuery.etcpf_colorbox({
        width: '600px',
        height: '420px',
		close: '<div class="custom-close-icon-etsy"></div>', // Use the custom close icon
        html: `
        <div class='categoryListRemoteFrame'>
            <div class='categoryListRemote'>
                <div class="categorylist">
                    <h1 id="etsy-category-selection">Etsy Categories</h1> ${spinner}
                    <div id='etsy_list' style='display:none'>${etcpf_getEtsyCategoryListcustom(localcategories, localCatId)}
                    </div>
                </div>
                <div class="categorylist_button">
                    <button class='button-primary' style='display: none' id='etcpfSaveCustomRemoteCategoryBtn' disabled>Save</button>
                </div>
            </div>
        </div>`
    });
};

function etcpf_getEtsyCategoryListcustom(localcategories, localCatId) {
    jQuery.ajax({
        url: ajaxurl,
        data: {
            level: 1,
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdGetcustomfeed_etsy,
            security: ETCPF.ETCPF_nonce,
            perform: 'getEtsyCategories',
            localcat: localcategories,
			localCatId: localCatId
        },
        type: 'post',
        success: function (res) {
            jQuery('.etsy_fetch_category_spinner').hide();
            jQuery('#etsy_list').show().html(res);
            jQuery('#etcpfSaveCustomRemoteCategoryBtn').show();
        }
    });
}

function etcpf_getEtsyCategoryList(chosen_category) {
    return etcpf_parseEtsyCategories(chosen_category);
}

function etcpf_parseEtsyCategories(chosen_category) {
    jQuery.ajax({
        url: ajaxurl,
        data: {
            level: 1,
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce
        },
        type: 'post',
        success: function (res) {
            jQuery('.etsy_fetch_category_spinner').hide();

            jQuery('#etsy_list').show().html(res);
            jQuery('#etcpfSaveRemoteCategoryBtn').show();
        }
    });
}

function etcpf_connectToEtsy() {
    jQuery.ajax({
        url: ajaxurl,
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyConnect,
            security: ETCPF.ETCPF_nonce,
            cmd: 'connect'
        },
        success: function (res) {
            window.location.reload();
        }
    });
}

var cpf_auth_url = "<?php echo $cpf_auth_url; ?>";

function etcpf_cpf_update_auth_url() {
    var site_id = jQuery('#cpf-etcpf_site_id').val();
    var sandbox = jQuery('#cpf-sandbox_mode').val();
    jQuery('#btn_connect').attr('href', cpf_auth_url + '&sandbox=' + sandbox + '&site_id=' + site_id);
    jQuery('#frm_site_id').attr('value', site_id);
    jQuery('#frm_sandbox').attr('value', sandbox);

}

function etcpf_etsy_custom_cat_tree(catId,localcat, selector, level, paths = null, taxonomy = null, localcategory) {
    let MappedCategories = JSON.parse(sessionStorage.getItem('Customfeedcategorymap'));
    MappedCategories.categories[localcat].remote_category = paths;
    MappedCategories.categories[localcat].taxonomy_path = taxonomy;
    MappedCategories.categories[localcat].showValue = jQuery(selector).val();
    jQuery(selector).parent('div').siblings('div.active').children('div').css('display', 'none');
    jQuery(selector).parent('div').children('div').css('display', 'block');
    jQuery(selector).parent('div').addClass('active');
    if (level == 0) {
        jQuery('#etcpfSaveCustomRemoteCategoryBtn').prop('disabled', true);
    }
    if (level > 0) {
        jQuery('#etcpfSaveCustomRemoteCategoryBtn').prop('disabled', false);
        jQuery('#etcpfSaveCustomRemoteCategoryBtn').on('click', function () {
            jQuery('#' + catId.replace(/,/g, '-')).val(jQuery(selector).val());
            sessionStorage.setItem('Customfeedcategorymap', JSON.stringify(MappedCategories));
            jQuery('#etcpf_cboxClose').click();
			console.log(MappedCategories);
            //After assigning the value we check the value for category.
            jQuery(".assign-multiple-remote-category").each( (key, items) =>  {
				console.log(jQuery(items).val())
                if(!jQuery(items).val().includes(":")) {
                    jQuery('#feed-error-display').html("Please map your WooCommerce categories to your desired Etsy categories");
                    return false;
                } else {
                    if ( jQuery('#feed-error-display').html() === "Please map your WooCommerce categories to your desired Etsy categories" ) {
                        // If the error message is present, hide it
                        jQuery('#feed-error-display').html("");
                    }
                }
            });
        });
    }
}

function etcpf_etsy_cat_tree(selector, level, paths = null, taxonomy = null) {

    jQuery(selector).parent('div').siblings('div.active').children('div').css('display', 'none');

    jQuery(selector).parent('div').children('div').css('display', 'block');
    jQuery(selector).parent('div').addClass('active');
    if (ETCPF.isTable) {
        jQuery(ETCPF.item).val(jQuery(selector).val());
        return;
    }
    if (level == 0) {
        jQuery('#etcpfSaveRemoteCategoryBtn').prop('disabled', true);
    }
    if (level > 0) {
        jQuery('#etcpfSaveRemoteCategoryBtn').prop('disabled', false);
        jQuery('#etcpfSaveRemoteCategoryBtn').on('click', function () {
			console.log( '1', jQuery(selector).val());
            jQuery('#remote_category').val(jQuery(selector).val());
        })
        if (this_item) {
            jQuery(this_item).val(jQuery(selector).val());
        }

        if (paths != null && taxonomy != null) {
            var category_path = paths;
            var full_taxonomy_path = taxonomy;
            jQuery('#etcpfSaveRemoteCategoryBtn').on('click', function () {
				console.log('2',jQuery('#etsy-category-path').val(category_path))
                jQuery('#etsy-category-path').val(category_path);
                jQuery('#etsy-taxonomy-path').val(full_taxonomy_path);
            })

        } else if (paths == null && taxonomy != null) {
            var category_path = paths;
            var full_taxonomy_path = taxonomy;
            jQuery('#etcpfSaveRemoteCategoryBtn').on('click', function () {
				console.log('3',jQuery('#etsy-category-path').val(category_path))
                jQuery('#etsy-category-path').val(category_path);
                jQuery('#etsy-taxonomy-path').val(full_taxonomy_path);
            });
        } else {
            jQuery('#etcpfSaveRemoteCategoryBtn').on('click', function () {
                jQuery('#etsy-category-path').val('');
                jQuery('#etsy-taxonomy-path').val('');
            })
        }

        jQuery('#etcpfSaveRemoteCategoryBtn').on('click', function () {
            jQuery('#etsy_category_display').val(jQuery(selector).val());
            jQuery('#etcpf_cboxClose').click();
            if ( jQuery('#feed-error-display').html() === "Please select your Etsy Categories!!" ) {
                // If the error message is present, hide it
                jQuery('#feed-error-display').html("");
            }
        })
    }
}

function etcpf_makeDefaultEtsyShipping(selector) {
    var shipping_id = jQuery(selector).val();
    jQuery('div#ajax-loader-cat-import').show();

    jQuery(selector).siblings('div.spinner1').find('img#loadgif2').css('display', 'block');
    jQuery.ajax({
        url: ajaxurl,
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            shipping_id: shipping_id,
            level: 6
        },
        type: "post",
        success: function (res) {
            alert(res);
            jQuery('div#ajax-loader-cat-import').hide();
            location.replace(location.protocol + '//' + location.host + '/wp-admin/admin.php?page=etsy-export-feed-manage');
            // etcpf_guide_to_create_new_feed();
        }
    });
}

function etcpf_makeDefaultEtsyReturnPolicy(selector) {
    var policy_id = jQuery(selector).val();
	console.log(policy_id)
    jQuery('div#ajax-loader-cat-import').show();

    jQuery(selector).siblings('div.spinner1').find('img#loadgif2').css('display', 'block');
    jQuery.ajax({
        url: ajaxurl,
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            policy_id: policy_id,
            level: 13
        },
        type: "post",
        success: function (res) {
            alert(res);
            jQuery('div#ajax-loader-cat-import').hide();
        }
    });
}

function etcpf_makeDefaultProcessingProfile(selector) {
    var profile_id = jQuery(selector).val();
    jQuery('div#ajax-loader-cat-import').show();

    jQuery(selector).siblings('div.spinner1').find('img#loadgif2').css('display', 'block');
    jQuery.ajax({
        url: ajaxurl,
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            processing_profile_id: profile_id,
            level: 16
        },
        type: 'post',
        success: function (res) {
            alert(res);
            jQuery('div#ajax-loader-cat-import').hide();
        }
    });
}

function etcpf_changeSettingsofEtsy() {
    var request = jQuery('#request_per_minute').val(),
        uploads = jQuery('#max_upload').val(),
        who_made = jQuery("#who_made").val(),
        when_made = jQuery("#when_made").val(),
        state = jQuery("#state").val(),
        etsy_api_limit = jQuery("#etsy_api_limit").val(),
        etsy_calculated_shipping = jQuery('#etsy_calculated_shipping').val();
    jQuery("#etsy-fkp-p").html("updating please wait...");
    jQuery.ajax({
        url: ajaxurl,
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            request_per_minute: request,
            max_upload: uploads,
            level: 9,
            who_made: who_made,
            when_made: when_made,
            state: state,
            etsy_api_limit: etsy_api_limit,
            etsy_calculated_shipping: etsy_calculated_shipping
        },
        type: "post",
        dataType: "json",
        success: function (res) {
            if (res.status == true) {
                var html = "<p>All changes have been updated!</p>";
                jQuery('#submitdiv').find('p').html(html);
                jQuery("#etsy-fkp-p").html("Updated.");

            } else {
                jQuery('#submitdiv').find('p').html(res.error_msg);
                jQuery("#etsy-fkp-p").html(res.error_msg);
            }
        }
    });
}

function etcpf_purge_data() {
    let purge_feed = jQuery('#etcpf_purge_feed').is(':checked');
    let purge_listing = jQuery('#etcpf_purge_listing').is(':checked');

    if (!purge_feed && !purge_listing) {
        alert('Please select at least one option.');
        return;
    }

    let content_to_be_deleted = purge_feed ? 'feed' : '';
    content_to_be_deleted = purge_listing ? 'listing' : content_to_be_deleted;
    content_to_be_deleted = (purge_feed && purge_listing) ? 'feed and listing' : content_to_be_deleted;

    var check = confirm(
        `Are you sure you want to delete all ${content_to_be_deleted} data? This can\'t be undone.`
    );
    if (check && purge_listing) {
        check = confirm(
            `Deleting the listings will unlink your WooCommerce products with Etsy listings and the listings won't be updated.\nManually uploading the unlinked listing will create a new listing in Etsy.\nProceed?`
        );
    }

    if (check) {
        jQuery('#etcpf_cboxClose').click();
        jQuery('#ajax-loader-cat-import').show()
        jQuery.ajax({
            url: ajaxurl,
            data: {
                action: 'exportfeed_etsy',
                feedpath: ETCPF.cmd_purge_shop_data,
                security: ETCPF.ETCPF_nonce,
                purge_feed: purge_feed,
                purge_listing: purge_listing,

            },
            type: "post",
            dataType: "json",
            success: function (res) {
                jQuery('#ajax-loader-cat-import').hide()
                alert(res.message);
            }
        }).then(() => {
            jQuery('#ajax-loader-cat-import').hide();
        });
    }
}
function etcpf_redeleteEtsyShop() {
	jQuery('#ajax-loader-cat-import-onboard').show()
	jQuery.ajax({
		url: ajaxurl,
		data: {
			action: 'exportfeed_etsy',
			feedpath: ETCPF.cmdEtsyProcessings,
			security: ETCPF.ETCPF_nonce,
			level: 10
		},
		type: "post",
		dataType: "json",
		success: function (res) {
			if (res.result === true) {
				etcpf_fetch_etsy_login_url();
				location.reload()
			} else {
				alert(res.msg);
			}
		}
	});

}
function etcpf_deleteEtsyShop() {
    var check = confirm('Are you sure ? You are about to delete the shop.');
    if (check) {
        jQuery.ajax({
            url: ajaxurl,
            data: {
                action: 'exportfeed_etsy',
                feedpath: ETCPF.cmdEtsyProcessings,
                security: ETCPF.ETCPF_nonce,
                level: 10
            },
            type: "post",
            dataType: "json",
            success: function (res) {
                if (res.result === true) {
                    alert(res.msg);
                    window.location.reload();
                } else {
                    alert(res.msg);
                }
            }
        });
    }
}

function etcpf_newShippingTemplate() {
    jQuery.ajax({
        url: ajaxurl,
        type: "post",
        data: {
            level: 2,
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
        },
        success: function (res) {
            jQuery('#the-list').append(res);
        }
    });
}

function etcpf_addShippingTemplate() {

    var title = jQuery('input[name=title]').val();
    var country_id = jQuery('select[name=origin_country_id]').val();
    var min_processing_days = parseInt(jQuery('input[name=min_processing_days]').val());
    var max_processing_days = parseInt(jQuery('input[name=max_processing_days]').val());
    var primary_cost = jQuery('input[name=primary_cost]').val();
    var secondary_cost = jQuery('input[name=secondary_cost]').val();
    var make_default = jQuery('#make_default:checked').val();
    var flag = 1;
    if (!make_default) {
        flag = 0;
    }
    if (!title) {
        jQuery('input[name=title]').focus();
        return;
    }
    if (!country_id) {
        jQuery('input[name=origin_country_id]').focus();
        return;
    }
    if (!min_processing_days) {
        jQuery('input[name=min_processing_days]').focus();
        return;
    }
    if (!max_processing_days) {
        jQuery('input[name=max_processing_days]').focus();
        return;
    }
    if (!primary_cost) {
        jQuery('input[name=primary_cost]').focus();
        return;
    }
    if (!secondary_cost) {
        jQuery('input[name=secondary_cost]').focus();
        return;
    }
    if (min_processing_days > max_processing_days) {
        jQuery('.msg_box_new_ship').find('th').html('Mininimum processing days cannot be greater than Maximum Processing days');
        return;
    }
    jQuery('.shipping_loader').show();
    var upload_data = {
        title: title,
        origin_country_id: country_id,
        min_processing_days: min_processing_days,
        max_processing_days: max_processing_days,
        primary_cost: primary_cost,
        secondary_cost: secondary_cost
    };
    jQuery.ajax({
        url: ajaxurl,
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            shipping_details: upload_data,
            flag: flag,
            level: 5
        },
        type: "post",
        success: function (res) {
            jQuery('.shipping_loader').hide();
            jQuery('#shipsubmit').html(res);
            window.location.reload();
        }
    });
}

function etcpf_addShippingTemplate(shop) {
    let url = `https://www.etsy.com/your/shops/${shop}/tools/shipping-profiles`;
    window.open(url, '_blank');
}
function etcpf_fetch_shipping_template(){
	let loader = jQuery('#ajax-loader-cat-import');
	loader.show()
	jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            level: 11
        },
        success: function (res) {
			window.location.href = 'admin.php?page=etsy-export-feed-upload&tab=imported_etsy';
			loader.hide();
        }
    });
}

function etcpf_updateShippingTemplate() {
	jQuery('div#ajax-loader-cat-import').show();
    let loader = `<div class="spinner-border spinner-border-sm text-light"
                    id="etcpf_shipping_template_loader"
                    role="status"
                    style="max-width:10px; max-height: 10px;"
                >
        </div>`;
    jQuery('button.etcpf_refresh_shipping_button').prop('disabled', true);
    jQuery('button.etcpf_refresh_shipping_button')
        .html(
            'Refreshing Shipping ' + loader
        );
    jQuery('div#etcpf_shipping_template_loader').show();
    jQuery('div#etcpf_setup_card_loader h4#etcpf_setup_card_title').html('Fetching Shipping templates');
    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            level: 11
        },
        success: function (res) {
            // localStorage.setItem("etcpf_shipping_default_alert", true);
            jQuery('button.etcpf_refresh_shipping_button')
                .html(
                    'Loading Shipping... ' + loader
                );

            const queryString = window.location.search;
            const urlParams = new URLSearchParams(queryString);
            const page = urlParams.get('page');
            const fetch = urlParams.get('fetch');
            const fetch_shipping = urlParams.get('fetch_shipping');
            const oauth_token = urlParams.get('oauth_token');
            const refresh_token = urlParams.get('refresh_token');
			jQuery('div#ajax-loader-cat-import').hide();

            if ('etsy-export-feed-shipping' == page && 'true' == fetch) {
                window.location.href = 'admin.php?page=etsy-export-feed-shipping';
            } else if ('etsy-export-feed-configure' == page && 'true' == fetch_shipping) {
                window.location.href = 'admin.php?page=etsy-export-feed-configure&tab=settings&selected_shipping=none';
            } else if ('etsy-export-feed-configure' == page && oauth_token && refresh_token) {
                window.location.href = 'admin.php?page=etsy-export-feed-configure&tab=settings&selected_shipping=none';
            } else {
                window.location.reload();
            }
        }
    });
}
function etcpf_updateShippingTemplateOnboard() {
    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            level: 11
        },
        success: function (res) {
			const queryString = window.location.search;
            const urlParams = new URLSearchParams(queryString);
            const page = urlParams.get('page');
            const oauth_token = urlParams.get('oauth_token');
            const refresh_token = urlParams.get('refresh_token');
			
			if ('etsy-export-feed-configure' == page && oauth_token && refresh_token) {
                window.location.href = 'admin.php?page=etsy-export-feed-configure';
            } else {
                window.location.reload();
            }
        }
    });
}
function etcpf_fetchReturnPoliciesFromEtsy() {
	jQuery('div#ajax-loader-cat-import').show();
    let loader = `<div class="spinner-border spinner-border-sm text-light"
                    id="etcpf_shipping_template_loader"
                    role="status"
                    style="max-width:10px; max-height: 10px;"
                >
        </div>`;
    jQuery('button.etcpf_fetch_return_policy').prop('disabled', true);
    jQuery('button.etcpf_fetch_return_policy')
        .html(
            'Fetching Return Policies ' + loader
        );
    jQuery('div#etcpf_shipping_template_loader').show();
    jQuery('div#etcpf_setup_card_loader h4#etcpf_setup_card_title').html('Fetching Return Policies');
    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            level: 12
        },
        success: function (res) {
            localStorage.setItem("etcpf_return_policy_alert", true);
            jQuery('button.etcpf_fetch_return_policy')
                .html(
                    'Loading Return Policies... ' + loader
                );

            const queryString = window.location.search;
            const urlParams = new URLSearchParams(queryString);
            const page = urlParams.get('page');
            const fetch = urlParams.get('fetch');

			jQuery('div#ajax-loader-cat-import').hide();

            if ('etsy-export-feed-return-policy' == page && 'true' == fetch) {
                window.location.href = 'admin.php?page=etsy-export-feed-return-policy';
            } else {
                window.location.reload();
            }
        }
    });
}

function etcpf_call_out_for_account() {
    var html;
    /*html = '<div class="noUserFrame">';
    html += '<div class="nouser" style="margin: 5px">';
    html += '<h1>Welcome To Etsy Feed Plugin</h1>';
    html += '<p>You need to connect with Etsy Shop First.</p>';
    html += '<p>Then only you can proceed to create new feed and select Etsy Categories.</p>';
    html += '<p><a href="'+ETCPF.cmdEtsyShop+'" class="button button-primary">Connect with Etsy</a>.</p>';
    html += '</div>';
    html += '</div>';*/
    html = '<div id="etcpf_connect_shop">';
    html += '<div id="etcpf_connect_header" style="text-align: center !important;"><h2>Connect to Etsy</h2></div>';
    html += '<div id="etcpf_connect_body"><h4 style="margin-left: 10px !important;">You need to connect with Etsy shop to create feeds.</h4></div>';
    html += '<div id="etcpf_connect_footer"><p style="margin-left: 10px !important;"><a href="' + ETCPF.cmdEtsyShop + '" class="button button-primary button-hero">Connect with Etsy</a></p></div>';
    html += '</div>';
    jQuery.etcpf_colorbox({
        html: html,
        closeButton: false,
        width: '443px',
        height: '208px',
        className: 'bordercurl'
    });
}

function etcpf_call_out_for_purge_data() {
    var html;
    html = `<div id="etcpf_purge_data">
                <div id="etcpf_purge_data_header" style="text-align: center !important;">
                    <h2>Purge Listing Data</h2>
                </div>
                <div id="etcpf_purge_data_body" style="margin: 10px !important;">
                    <p style="font-size: 19px !important;">
                        Are you sure you want to delete the feed and listing data?<br/>This can\'t be undone.
                    </p>
                    <input type="checkbox" id="etcpf_purge_feed">
                    <label for="vehicle1"> Delete all feeds</label><br>
                    <input type="checkbox" id="etcpf_purge_listing">
                    <label for="vehicle2"> Delete all uploaded listings data </label><br>
                </div>
                <div id="etcpf_purge_data_footer">
                    <p style="margin-left: 10px !important;">
                        <a href="#_" onclick="etcpf_purge_data()" class="button button-primary button-hero">
                            Purge Data
                        </a>
                    </p>
                </div>
            </div>`;
    jQuery.etcpf_colorbox({
        html: html,
        minWidth: "33%",
        minHeight: "33%",
        closeButton: true,
        fixed: true,
        className: 'bordercurl'
    });
}

function etcpf_guide_to_etsy_shipping() {
    var html;
    html = '<div class="noShippingFrame">';
    html += '<div class="noshipping" style="margin: 5px">';
    html += '<h1>Few More Steps</h1>';
    html += '<p>Congratulation on connecting Etsy with Etsy Sync.</p>';
    html += '<p>Now lets define some shipping template.</p>';
    html += '<p><a href="' + ETCPF.cmdEtsyShop + ETCPF.cmdEtsyShipping + '" class="button button-primary"> Make Shipping Template</a></p>';
    html += '</div>';
    html += '</div>';
    jQuery.etcpf_colorbox({
        html: html,
        closeButton: false
    });
}

function etcpf_guide_to_create_new_feed() {
    var html;
    html = '<div class="noShippingFrame">';
    html += '<div class="noshipping" style="margin: 5px">';
    html += '<h1>Setup Completed!</h1>';
    html += '<p>You are now ready to create some Feed and upload.</p>';
    html += '<p>Proceed to create feed or you can make some changes regarding to feeds and system functionality.</p>';
    html += '<p></p>';
    html += '<p><a href="' + ETCPF.cmdEtsyShop + ETCPF.cmdEtsyCreateFeed + '" class="button button-primary">Start Creating Feed</a> OR';
    html += '<p><a href="' + ETCPF.cmdEtsyShop + ETCPF.cmdEtsyConfiguration + '" class="button button-primary">To Some Settings</a>';
    html += '</p>';
    html += '</div>';
    html += '</div>';
    jQuery.etcpf_colorbox({
        html: html,
        closeButton: false
    });
}

function etcpf_guide_to_upload() {
    var html;
    html = '<div class="noShippingFrame">';
    html += '<div class="noshipping" style="margin: 5px">';
    html += '<h1>New listings Created</h1>';
    html += '<p>Your listings to be uploaded.</p>';
    html += '<p>Proceed to manage listings and upload, or you can click the button below.</p>';
    html += '<strong>Before you proceed further, please add these lines of cron schedules to cpanel of your website:</strong><br> <blockquote>php -f ' + ETCPF.cmdEtsyUploadFeed + ' > /dev/null</blockquote>';
    html += '<p>If you are new to scheduling a cron. Please follow this guidance <a href="https://documentation.cpanel.net/display/ALD/Cron+Jobs" target="_blank">here</a>.</p>';
    html += '<p><a href="' + ETCPF.cmdEtsyUploadData + '" class="button button-primary">Start Uploading</a>';
    html += '</p>';
    html += '</div>';
    html += '</div>';
    jQuery.etcpf_colorbox({
        html: html,
        closeButton: false
    });
}

function etcpf_etsy_success_verification() {
    // etcpf_reloadpage();
    window.open('http://www.exportfeed.com/etsy-connected-successfully/', '_blank');
    window.focus();

}

function etcpf_reloadpage() {
    window.location.href = ETCPF.cmdEtsyShop;
}

function etcpf_get_product_list_by_feeds() {
    var category = jQuery('select[name=feeds]').val();
    // var products = jQuery('select[name=product_status]').val();
    jQuery.ajax({
        url: ajaxurl,
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            level: 'fetch_products',
            feed_id: category
            // products : products
        },
        type: 'post',
        success: function (res) {
            jQuery('#etcpf-product-list').html(res);
        }
    });
}

function etcpf_upload_listing(id, category) {
    jQuery.etcpf_colorbox({
        width: '500px',
        height: '420px',
		close: '<div class="custom-close-icon"></div>', // Use the custom close icon
        html: "<div class='etsyUploadStatus'><div class='Upload'><h1>Upload Status</h1><div id='upload_list'>" + ETCPF.loadImg + etcpf_uploadListing(id, category) + "</div><div id='status_message'></div></div></div>"
    });
}

function etcpf_uploadListing(id, category) {
    load_img = '<img src="' + ETCPF.plugins_url + "images/spinner-2x.gif" + '" id="load_img" />';
    jQuery.ajax({
        url: ajaxurl,
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            level: 'upload_to_etsy',
            remote_category: category,
            item_id: id
        },
        type: 'post',
        success: function (res) {
            jQuery('#upload_list').hide();
            jQuery('#status_message').append(res);
        }
    });
}

function etcpf_get_etsy_category(item) {
    jQuery.etcpf_colorbox({
        width: '500px',
        height: '420px',
		close: '<div class="custom-close-icon"></div>', // Use the custom close icon
        html: "<div class='categoryListRemoteFrame'><div class='categoryListRemote'><h1>Categories</h1><div id='etsy_list'>" + etcpf_listEtsyCategory(item) + "</div></div></div>"
    });
}

function etcpf_listEtsyCategory(item) {
    ETCPF.isTable = true;
    ETCPF.item = item;
    etcpf_parseEtsyCategories();
}

function etcpf_refreshEtsyUploadStatus() {
    jQuery.ajax({
        url: ajaxurl,
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            level: 'update_upload_message'
        },
        type: 'post',
        success: function (res) {
            console.log(res);
        }
    });
}

function etcpf_view_etsy_uploaded_listing(item_id, thisItem) {
    var upload_details = {
        details_id: jQuery(thisItem).siblings('input[type=hidden].details_id').val(),
        shop_id: jQuery(thisItem).siblings('input[type=hidden].shop_id').val(),
        shipping_template_id: jQuery(thisItem).siblings('input[type=hidden].shipping_template_id').val(),
        listing_id: jQuery(thisItem).siblings('input[type=hidden].listing_id').val(),
        who_made: jQuery(thisItem).siblings('input[type=hidden].who_made').val(),
        when_made: jQuery(thisItem).siblings('input[type=hidden].when_made').val(),
        state: jQuery(thisItem).siblings('input[type=hidden].state').val(),
        is_supply: jQuery(thisItem).siblings('input[type=hidden].is_supply').val()
    };
    var html = "<div>";
    html += "<p>LISTING ID : " + upload_details.listing_id + "</p>";
    html += "<p>Shipping Template : " + upload_details.shipping_template_id + "</p>";
    html += "<p>Etsy User : " + upload_details.shop_id + "</p>";
    html += "<p>State : " + upload_details.state + "</p>";
    html += "<p>When Made : " + upload_details.when_made + "</p>";
    html += "<p>Who Made : " + upload_details.who_made + "</p>";
    html += "<div>";
    jQuery.etcpf_colorbox({
        width: '500px',
        height: '420px',
		close: '<div class="custom-close-icon"></div>', // Use the custom close icon
        html: html
    });
}

function etcpf_upload_in_bulk(opt) {
    if ((jQuery('tbody[data-wp-lists]').find('input:checkbox:checked').length) == 0) {
        alert("Please select atleast one product from product search list.");
        return false;
    }
    jQuery('tbody[data-wp-lists]').find('input:checkbox:checked').each(function (i, data) {

        var product_id = jQuery(this).val();
        var remote_category = jQuery(this).attr('data-remote');
        etcpf_upload_listing(product_id, remote_category);
    });
}

function etcpf_doupload_listing() {
    jQuery('#report_msg').html('Uploading if any products are left to be uploaded.');
    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdUploadListing,
            security: ETCPF.ETCPF_nonce,
        },
        success: function (res) {
            jQuery('#report-msg').html(res);
        }
    });
}

//first fetch url function to run
function etcpf_fetch_etsy_login_url() {
    jQuery('.etcpf_fetch_login_url').show();
    jQuery('button.button.button-primary.etsy-connector').prop('disabled', true);
    jQuery.ajax({
        url: ajaxurl,
        data: {
            security: ETCPF.ETCPF_nonce,
            feedpath: ETCPF.cmdEtsyProcessings,
            action: 'exportfeed_etsy',
            level: 'save_credentials'
        },
        type: 'post',
        dataType: 'json',
        success: function (res) {
            etcpf_fetch_login_url(this);
        }
    });
}

function etcpf_fetch_login_url(selector) {
    var anchor = selector;

    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdFetchLoginURL,
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            jQuery('.etcpf_fetch_login_url').hide();

            if (res.success) {
                location.href = res.url;
				localStorage.setItem('etcpf_connect_clicked', '1')
            } else {
                alert("Seems like you made an error on API connection details. Please try again.");
                location.reload();
            }

        },
		error: function (res) {
			console.log(res)
        }
    });
}

let isAuthorized = false; // Global flag to prevent multiple executions
let isReverseSyncDone = false; // Flag to prevent multiple executions of etcpf_doReverseSync for 'from-shipping'

function etcpf_authorize() {
    jQuery('button.etcpf_authorize_etsy_token_button').prop('disabled', true);
    jQuery('.etcpf_authorize_etsy_token').show();
    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdAuthorizeURL,
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            console.log(res)
            if (res.success) {
                etcpf_updateShippingTemplateOnboard();
				etcpf_updateProductionPartner('onboarding');
				etcpf_updateProcessingProfiles('onboarding');
            } else {
				jQuery('#ajax-loader-cat-import-onboard').hide()
				alert('Daily rate limit reached, please contact us for more details');
			}
        }
    });
}

function etcpf_updateProductionPartner(fromFeed = ''){
	let loader = jQuery('#ajax-loader-cat-import');
	loader.show();
	jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            level: 14
        },
        success: function (res) {
            console.log(res)
			if(fromFeed !== 'onboarding'){
				loader.hide()
			}
			if (fromFeed === "fromFeed") {
                // Reload the page
                location.reload();
            }
        }
    });
}

function etcpf_updateProcessingProfiles(fromFeed = ''){
	let loader = jQuery('#ajax-loader-cat-import');
	loader.show();
	jQuery.ajax({
		url: ajaxurl,
		type: 'post',
		data: {
			action: 'exportfeed_etsy',
			feedpath: ETCPF.cmdEtsyProcessings,
			security: ETCPF.ETCPF_nonce,
			level: 15
		},
		success: function (res) {
			console.log(res)
			if(fromFeed !== 'onboarding'){
				loader.hide()
			}
			if (fromFeed === "fromFeed") {
				// Reload the page
				location.reload();
			}
		}
	});
}

function etcpf_updateListing() {
    jQuery('.etcpf_edit_loader').show();
    var listing_id = jQuery('input[name=listing_id]').val();
    var id = jQuery('input[name=item_id]').val();
    var who_made = jQuery('#who_made').val();
    var when_made = jQuery('input[name=when_made]').val();
    var state = jQuery('#state').val();
    var shipping_template_id = jQuery('#shippingTemplate').val();

    if (who_made < 1)
        jQuery('#who_made').focus();

    if (when_made < 1)
        jQuery('input[name=item_price]').focus();

    if (state < 1)
        jQuery('#state').focus();

    if (shipping_template_id < 1)
        jQuery('#shippingTemplate').focus();

    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdUpdateItem,
            security: ETCPF.ETCPF_nonce,
            listing_id: listing_id,
            who_made: who_made,
            when_made: when_made,
            state: state,
            shipping_template_id: shipping_template_id,
            id: id
        },
        success: function (res) {
            jQuery('.etcpf_edit_loader').hide();
            if (res) {
                jQuery('#submit_msg_box').html(res.msg);
                clearInterval(feedFetchTimer);
            }
        }
    });
    feedFetchTimer = window.setInterval(function () {
        etcpf_submitFeedStatus()
    }, 500);
}

function etcpf_submitFeedStatus() {
    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdUploadStatus,
            security: ETCPF.ETCPF_nonce
        },
        success: function (res) {
            jQuery('#submit_msg_box').html(res);
        }
    });
}

function etcpf_add_new_shipping() {
    var zone_ids = [];
    jQuery('.woocommerce_zones:checked').each(function () {
        zone_ids.push(jQuery(this).val());
    });
    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            level: 'create_new_shipping',
            zone_ids: zone_ids
        },
        success: function (res) {
            console.log(res);
        }
    });
}

let uploadfeedInterval;

function etcpf_runJsCronForUpload(feedId, status = 'START') {
    ajaxRequest = null;
    etcpf_AjaxCall = null;
    jQuery("#showspin").html("Uploading...");
	etcpf_doUploadFeed(feedId, status);

}

function etcpf_runJsCronForImport(status='START') {
	ajaxRequest = null;
	etcpf_AjaxCallImport = null;
	etcpf_doImportProducts(status);
}

var etcpf_getCurrentListing = function (FeedId) {
    let resubmit = jQuery('#etsy-feed-resubmit').val(),
        uploadType = jQuery('input[name=choose]:checked').val(),
        variation_profile = jQuery('#variation-upload-type').val();

    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyUploadFeed,
            security: ETCPF.ETCPF_nonce,
            feed_id: FeedId,
            resubmit: resubmit,
            status: 'FetchAllItemIds',
            uploadType: uploadType,
            variation_profile: variation_profile
        },

        success: function (items) {
            ITEMSIDS = items.data;
            if (items.data.length > 0) {
                etcpf_runJsCronForUpload(FeedId, 'START');
            } else {
                let c = confirm("It seems all the listing are uploaded, do you want to reupload instead ?");
                if (c === true) {
                    location.replace(location.protocol + '//' + location.host + '/wp-admin/admin.php?page=etsy-export-feed-manage&task=upload&cmd=upload&id=' + FeedId + '&resubmit=1');
                }
            }
        },

        error: function (res) {
            console.log("Error");
        }
    });
};

ITEMSIDS = null;
function etcpf_UploadTheItem(itemid, feed_id, status) {
    jQuery('.etcpf-loader').show();
    let doneStatus = false;
    if (etcpf_AjaxCall == null) {

        jQuery('.item_id').html("Fetching...");
        jQuery('.upload_result').html('Fetching...');
        jQuery('.variation_result').html('Fetching...');
        jQuery('.message_span').html('Uploading...');
        resubmit = jQuery('#etsy-feed-resubmit').val();
        updatefailed = jQuery('#etsy-feed-uploadfailed').val();

        etcpf_AjaxCall = jQuery.ajax({
            url: ajaxurl,
            type: 'post',
            dataType: 'json',
            data: {
                action: 'exportfeed_etsy',
                feedpath: ETCPF.cmdEtsyUploadFeed,
                security: ETCPF.ETCPF_nonce,
                feed_id: feed_id,
                resubmit: resubmit,
                uploadfailed: updatefailed,
                status: status
            },
            success: function (res) {
                if (res) {
                    var pid = res.item_id;
                    var listing_id = res.listing_id;
                    var listing_upload_result = '';

                    if (res.status == 'FINISH_CONFIRMED') {
                        jQuery(".etcpf-loader-div").html("COMPLETED");
                        jQuery(".etcpf-footer-action .spinner").hide();
                        jQuery("#showspin").attr("disabled", true);
                        doneStatus = true;
						jQuery("#showspin").text("Finished").hide();

                    } else if (res.status == 'HAULT') {
                        jQuery('.item_id').html("Haulted");
                        jQuery('.upload_result').html('Haulted');
                        jQuery('.variation_result').html('Haulted');
                        jQuery('.message_span').html('Haulted because api limit exceded. Try again in ' + res.time + ' hours.').css({'color': 'red'});
                        jQuery("#showspin").html("Haulted");
                    }

                    etcpf_handleHtmlResponse(res, function (error, data) {
                        if (data == true) {
                            return true;
                        }
                    });

					jQuery('#uploaded-table').DataTable().destroy();
					var datatable = jQuery('#uploaded-table').DataTable({
						searching: true,
					});
					var customDivHTML = `
					<div class="etsy-filter" style="margin-right: 15px;">
						<label for="etsy-state-filter-label">Filter By Etsy State:</label>
						<select id="etsy-state-filter">
						<option value="">all</option>
						<option value="active">active</option>
						<option value="draft">draft</option>
						<option value="inactive">inactive</option>
						<option value="failed">failed</option>
						</select>
					</div>
					`;

					var parentDiv = document.getElementById("uploaded-table_filter");
					console.log(parentDiv, "in js 3");
					parentDiv.insertAdjacentHTML("afterbegin", customDivHTML);
					jQuery('#etsy-state-filter').on('change', function() {
						var selectedState = jQuery(this).val();
					  	datatable.column(2).search("^"+selectedState, true, false);
					  	datatable.draw();
				  	});
                }
            },
            error: function (res) {
                clearInterval(uploadfeedInterval);
            }
        });

    }
}
function etcpf_doImportProducts(status='START'){
	if(LISTINGIDS.length > 0){
		if (etcpf_AjaxCallImport === null) {
			let listing_id = LISTINGIDS.pop();
			etcpf_AjaxCallImport = jQuery.ajax({
                url: ajaxurl,
                type: 'post',
                dataType: 'json',
                data: {
                    action: 'exportfeed_etsy',
                    feedpath: ETCPF.handleImportProductFromEtsy,
                    security: ETCPF.ETCPF_nonce,
					listing_id: listing_id,
                    status: status,
                },
                success: function (res) {
					etcpf_AjaxCallImport = null;
					if (res.status == 'CONTINUE') {
						if (res.message === 'Product Import Limit Reached') {
							jQuery('.message_span').html('Haulted because product upload limit reached. ').css({'color': 'red'});
							jQuery('.spinner').hide();
							jQuery("#showspin").html("Haulted");
							jQuery("#showspin").attr("disabled", true);
							jQuery('#etcpf-upgrade-account-popup-modal').show();
							ajaxRequest = null;
							etcpf_AjaxCallImport = null;
							etcpf_doImportProducts('CONTINUE');
						} else {
							ajaxRequest = null;
							etcpf_AjaxCallImport = null;
							etcpf_doImportProducts('CONTINUE');
						}
					}
					etcpf_handleHtmlResponseImport(res, function (error, data) {
						if (data == true) {
							return true;
						}
					});
				},
				error: function (res) {
                    // clearInterval(uploadfeedInterval);
                    alert("Error");
					window.location.reload();
                }
			});
		}
	} else {
		jQuery('#ajax-loader-cat-import-woocommerce-import').addClass('completed');
		jQuery('.loader-animation').text('Product Import Process Completed');
		// Create and display the close button
		let closeButton = jQuery('<button>Close</button>').css({
			display: 'block',
			margin: '20px auto',
			padding: '10px 20px',
			'background-color': '#0073aa',
			color: '#fff',
			border: 'none',
			'border-radius': '5px',
			cursor: 'pointer'
		});
		
		jQuery('#import-close-button').append(closeButton);
		closeButton.on('click', function() {
			window.location.reload();
		});
	}
}

function etcpf_doUploadFeed(feedID = null, status = 'START') {
	jQuery("#uploaded-table_info").hide();
	jQuery("#uploaded-table_paginate").hide();
	if (jQuery('.variation-toggle').hasClass('show')) {
		jQuery('.variation-toggle.show').click();
	}	
	jQuery('.variation-toggle').addClass('disabled');
    jQuery(".spinner").show();
    jQuery('.etcpf-loader').show();
    let doneStatus = false;
    if (ITEMSIDS.length > 0 ) {
        if (etcpf_AjaxCall === null) {
            let item_id = ITEMSIDS.pop();
            let itemid = item_id.id;
            jQuery('.item_id').html("Fetching...");
            jQuery('.upload_result').html('Fetching...');
            jQuery('.variation_result').html('Fetching...');
            jQuery('.message_span').html('Uploading...');
            let resubmit = jQuery('#etsy-feed-resubmit').val(),
                uploadType = jQuery('input[name=choose]:checked').val(),
                variation_profile = jQuery('#variation-upload-type').val(),
                updatefailed = jQuery('#etsy-feed-uploadfailed').val();

            etcpf_AjaxCall = jQuery.ajax({
                url: ajaxurl,
                type: 'post',
                dataType: 'json',
                data: {
                    action: 'exportfeed_etsy',
                    feedpath: ETCPF.cmdEtsyUploadFeed,
                    security: ETCPF.ETCPF_nonce,
                    feed_id: feed_id,
                    resubmit: resubmit,
                    item_id: itemid,
                    uploadfailed: updatefailed,
                    status: status,
                    uploadType: uploadType,
                    variation_profile: variation_profile
                },
                success: function (res) {
                    etcpf_AjaxCall = null;
                    if (res) {
                        if (res.status === 'error') {
                            alert(res.message);
                            // clearInterval(uploadfeedInterval);
                            location.reload();
                            return;
                        }
                        let pid = res.item_id,
                            listing_id = res.listing_id,
                            listing_upload_result = '';

                        if (res.status == 'FINISH_CONFIRMED') {
                            // clearInterval(uploadfeedInterval);
                            jQuery(".etcpf-loader-div").html("COMPLETED");
                            jQuery(".etcpf-footer-action .spinner").hide();
                            jQuery("#showspin").attr("disabled", true);
                            doneStatus = true;
							jQuery("#showspin").text("Finished").hide();

                        } else if (res.status == 'FINISHED') {
                            ajaxRequest = null;
                            etcpf_AjaxCall = null;
                            // clearInterval(uploadfeedInterval);
                            etcpf_doUploadFeed(feedID, 'FINISHED');

                        } else if (res.status == 'CONFIRM_FINISHED') {
                            ajaxRequest = null;
                            etcpf_AjaxCall = null;
                            // clearInterval(uploadfeedInterval);
                            etcpf_doUploadFeed(feedID, 'CONFIRM_FINISHED');

                        } else if (res.status == 'HAULT') {
                            jQuery("#showspin").attr("disabled", true);
                            jQuery('.item_id').html("Haulted");
                            jQuery('.upload_result').html('Haulted');
                            jQuery('.variation_result').html('Haulted');
                            jQuery('.message_span').html('Haulted because api limit exceded. Try again in ' + res.time + ' hours.').css({'color': 'red'});
                            jQuery("#showspin").html("Haulted");
                            clearInterval(uploadfeedInterval);
                            return;

                        } else if (res.status == 'CONTINUE') {
                            if ((res.failed_reason && res.failed_reason.includes("oauth_problem"))) {
                                console.log('Oauth Connection problem');
                                etcpf_deleteAccountOauth();
                                // clearInterval(uploadfeedInterval);
                            } else if (res.planStatus === 'UPGRADE') {
								jQuery('.message_span').html('Haulted because product upload limit reached. ').css({'color': 'red'});
								jQuery('.spinner').hide();
								jQuery("#showspin").html("Haulted");
								jQuery("#showspin").attr("disabled", true);
								jQuery('#etcpf-upgrade-account-popup-modal').show();
								ajaxRequest = null;
                                etcpf_AjaxCall = null;
                                etcpf_doUploadFeed(feedID, 'CONTINUE');
							} else {
                                ajaxRequest = null;
                                etcpf_AjaxCall = null;
                                etcpf_doUploadFeed(feedID, 'CONTINUE');
                            }
                        }

                        if (ITEMSIDS.length <= 0) {
							jQuery("#showspin").text("Finished").hide();
                            jQuery('.spinner').hide();
                        }

                        etcpf_handleHtmlResponse(res, function (error, data) {
                            if (data == true) {
                                return true;
                            }
                        });

						jQuery('#uploaded-table').DataTable().destroy();
						var datatable = jQuery('#uploaded-table').DataTable({
							searching: true,
						});
						jQuery("#uploaded-table_info").hide();
						jQuery('.variation-toggle').addClass('disabled');
						jQuery("#uploaded-table_paginate").hide();
						var customDivHTML = `
						<div class="etsy-filter" style="margin-right: 15px;">
							<label for="etsy-state-filter-label">Filter By Etsy State:</label>
							<select id="etsy-state-filter">
							<option value="">all</option>
							<option value="active">active</option>
							<option value="draft">draft</option>
							<option value="inactive">inactive</option>
							<option value="failed">failed</option>
							</select>
						</div>
						`;

						var parentDiv = document.getElementById("uploaded-table_filter");
						console.log(parentDiv, "in js 3");
						parentDiv.insertAdjacentHTML("afterbegin", customDivHTML);
						jQuery('#etsy-state-filter').on('change', function() {
							var selectedState = jQuery(this).val();
						  	datatable.column(2).search("^"+selectedState, true, false);
						  	datatable.draw();
					    });
						if (jQuery("#showspin").text() === "Finished") {
							jQuery("#uploaded-table_info").show();
							jQuery('.variation-toggle').removeClass('disabled');
							jQuery("#uploaded-table_paginate").show();
						}
                    } else {
                        jQuery('.item_id').html("Haulted");
                        jQuery('.upload_result').html('Haulted');
                        jQuery('.variation_result').html('Haulted');
                        jQuery('.message_span').html('Haulted because something went wrong. Please try again later. ').css({'color': 'red'});
                        jQuery("#showspin").html("Haulted");
                        jQuery('.spinner').hide();
                    }

                },

                error: function (res) {
                    // clearInterval(uploadfeedInterval);
                    alert("Error");
                }
            });

        }
    } else {
        // clearInterval(uploadfeedInterval);
		jQuery("#showspin").text("Finished").hide();
        jQuery('.spinner').hide();
    }
}

function etcpf_deleteAccountOauth() {
    r = confirm("We are unable to authenticate with your Etsy account. Please reconnect to your Etsy shop to authenticate.");
    if (r == true) {
        jQuery.ajax({
            url: ajaxurl,
            type: 'post',
            data: {
                action: 'exportfeed_etsy',
                feedpath: ETCPF.cmdEtsyProcessings,
                security: ETCPF.ETCPF_nonce,
                level: 'reconnect_etsy'
            },
            success: function (res) {
                window.location.href = 'admin.php?page=etsy-export-feed-configure';
            }
        });
    }
}

function etcpf_delete_listing(listing_id, selector) {
    r = confirm("Are you sure you want to delete.");
    if (r == false) {
        return false;
    }
    t = selector;
    etcpf_AjaxCall = jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyUploadFeed,
            security: ETCPF.ETCPF_nonce,
            resubmit: 0,
            uploadfailed: 0,
            uploaditembyid: 0,
            itemId: listing_id,
			feed_id: feed_id,
            status: 'DELETE'
        },
        success: function (res) {
            if (res) {
                jQuery(selector).closest('tr').html("<td style='color: #ffffff;' colspan='5'>Particular Product Removed</td>").css({
                    'text-align': 'center',
                    'background-color': 'red'
                }).delay(800).fadeOut('slow', function () {
                    jQuery(selector).closest('tr').remove();
                });
            } else {
                alert("product could not be deleted. Please try again later");
            }
        },

        error: function (res) {
            alert("Error");
        }
    });
}

jQuery(document).on('click', '.relist-to-etsy', async function (e) {
    e.preventDefault();
    t = this;
    let identifier = jQuery(this).attr('data-id');
    let parentId = jQuery(this).parent().attr('id');
    let resubmit = jQuery('#etsy-feed-resubmit').val();
	let shopName = jQuery("#shop_name").val();
    let updatefailed = jQuery('#etsy-feed-uploadfailed').val(),
        uploadType = jQuery('input[name=choose]:checked').val(),
        variation_profile = jQuery('#variation-upload-type').val();
    let c = confirm("Are you sure you want to relist this item. We didn't find this listing in etsy, but you can recheck to confirm. Continue Anyway ?");
    if (c == true) {
        if (etcpf_AjaxCall != null) {
            await new Promise(resolve => setTimeout(resolve, 3000));
        }

        etcpf_AjaxCall = jQuery.ajax({
            url: ajaxurl,
            type: 'post',
			dataType: 'json',
            data: {
                action: 'exportfeed_etsy',
                feedpath: ETCPF.cmdEtsyUploadFeed,
                security: ETCPF.ETCPF_nonce,
                resubmit: resubmit,
				feed_id: feed_id,
                uploadfailed: updatefailed,
                uploaditembyid: true,
                itemId: identifier,
                status: 'REUPLOAD',
                uploadType: uploadType,
                variation_profile: variation_profile
            },
            success: function (res) {
                if (res) {
                    var pid = res.item_id;
                    var listing_id = res.listing_id;
                    var listing_upload_result = '';
                    if (res.status == 'SUCCESS' || res.status == 'CONTINUE') {
                        etcpf_AjaxCall = null;
                        let pid = res.item_id;
                        jQuery(".etcpf-loader-div").html("COMPLETED");
                        jQuery(".etcpf-footer-action .spinner").hide();
                        jQuery("#showspin").attr("disabled", true);
                        doneStatus = true;
						jQuery("#showspin").text("Finished").hide();
						if (listing_id && (res.hasOwnProperty('failed_reason') == true && res.failed_reason != 'null')) {
							var img = null;
							var statusResult = 'Re-Uploaded Successfully';
							var htmlclass = "etsy-success";
						} else {
							var img = "alert.png";
							if (!listing_id) {
								var statusResult = 'Re-upload failed';
							} else {
								var statusResult = 'Re-uploaded Successfully';
							}
							var htmlclass = "error";
						}
                        if (res.variation_result) {
							dataTable.rows().every(function (rowIdx, tableLoop, rowLoop) {
								var rowData = this.data(); // Get the data for the current row
								var pidToFind = rowData[3];
								const regex = /id="upload_status_message_(\d+)"/;
								const matchFound = pidToFind.match(regex);
								if (Array.isArray(matchFound)){
									pids = matchFound[1];
								} else {
									pids = matchFound;
								}
								if(pids){
									var match = pids.match(/\d+/);
									var pidSelected = match[0];
									if (pid === pidSelected) {
										var sku = res.data.sku;
										var state = res.current_etsy_state;
										if(state == "edit"){
											var state = "inactive";
										}
										var listingId = res.listing_id;
										var result = statusResult;
										if (htmlclass == "error"){
											var result = '<p><span style="color:red;" id="upload_status_message_' + pid + '" class="error-resolve-msg' + htmlclass + '">' + result + '</span></p>';
										} else {
											var result = '<p><span style="color:green;" id="upload_status_message_' + pid + '" class="error-resolve-msg' + htmlclass + '">' + result + '</span></p>';
										}

										if(listingId){
											var viewOnEtsy = `<span style="display:block;"><a href="https://www.etsy.com/your/shops/${shopName}/listing-editor/edit/${listingId}" target="_blank" class="view-on-etsy">View on Etsy</a></span>`;
										}
										if (viewOnEtsy){
											var updatedData = [rowData[0], sku, state, result, viewOnEtsy].concat(rowData.slice(5));
										} else {
											var updatedData = [rowData[0], sku, state, result].concat(rowData.slice(4));
										}

										var row = dataTable.row(this.index());
										row.data(updatedData);
										dataTable.draw();
									}
								}
							});
                        } else {
							test = res;
							fail_reason = res.failed_reason;
							if(fail_reason){
								if (fail_reason.includes("For Calculated Shipping, Length, Width, Height, and Weight of Product is mandatory.")) {
									jQuery('#upload_status_message_' + pid).html("For Calculated Shipping, Length, Width, and Height of Product is mandatory. Please check if any of them is missing <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>").css("color", "red");
								} else if (fail_reason.includes("Length must be greatest dimension or the weight must be in the range of shipping carrier.")) {
									jQuery('#upload_status_message_' + pid).html("Length must be greatest dimension or the weight must be in the range of shipping carrier. Please contact your shipping carrier for more details. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>").css("color", "red");
								} else if (fail_reason.includes("You may require a production partner to upload the product to Etsy.")) {
									jQuery('#upload_status_message_' + pid).html("You may require a production partner to upload the product to Etsy. Please edit the feed in that case. If that is not the case please <a href='https://www.exportfeed.com/contact/ target='_blank'>contact support</a>.").css("color", "red");
								} else if (fail_reason.includes("Product quantity is missing")) {
									jQuery('#upload_status_message_' + pid).html("Product quantity is missing").css("color", "red");
								} else if (fail_reason.includes("Product quantity and price is missing")) {
									jQuery('#upload_status_message_' + pid).html("Product quantity and price is missing").css("color", "red");
								}  else if (fail_reason.includes("Etsy weight unit is missing.")) {
									jQuery('#upload_status_message_' + pid).html("Etsy weight unit is missing. If not missing Please check settings and select etsy dimensions and save. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>").css("color", "red");
								} else if (fail_reason.includes("Product price is missing")){
									jQuery('#upload_status_message_' + pid).html("Product price is missing").css("color", "red");
								} else if (fail_reason.includes("Product weight is missing.")) {
									jQuery('#upload_status_message_' + pid).html("Product Weight is missing for this product. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>").css("color", "red");
								} else if (fail_reason.includes("Product length is missing.")) {
									jQuery('#upload_status_message_' + pid).html("Product Length is missing for this product. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>").css("color", "red");
								} else if (fail_reason.includes("Product height is missing.")) {
									jQuery('#upload_status_message_' + pid).html("Product Height is missing for this product. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>").css("color", "red");
								} else if (fail_reason.includes("Product width is missing.")) {
									jQuery('#upload_status_message_' + pid).html("Product Width is missing for this product. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>").css("color", "red");
								} else if (fail_reason.includes("Product Weight must be greater than zero.")) {
									jQuery('#upload_status_message_' + pid).html("Product Weight must be greater than zero. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>").css("color", "red");
								} else if (fail_reason.includes("Product Height must be greater than zero.")) {
									jQuery('#upload_status_message_' + pid).html("Product Height must be greater than zero. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>").css("color", "red");
								} else if (fail_reason.includes("Product Length must be greater than zero.")) {
									jQuery('#upload_status_message_' + pid).html("Product Length must be greater than zero. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>").css("color", "red");
								} else if (fail_reason.includes("Product Width must be greater than zero.")) {
									jQuery('#upload_status_message_' + pid).html("Product Width must be greater than zero. <br><a href='https://exportfeed.helpscoutdocs.com/article/501-how-to-create-calculated-shipping-profile-in-woocommerce-etsy-integration' target='_blank'> How to use calculated shipping ? </a>").css("color", "red");
								}
							} else {
								dataTable.rows().every(function (rowIdx, tableLoop, rowLoop) {
									var rowData = this.data(); // Get the data for the current row
									var pidToFind = rowData[3];
									const regex = /id="upload_status_message_(\d+)"/;
									const matchFound = pidToFind.match(regex);
									if (Array.isArray(matchFound)){
										pids = matchFound[1];
									} else {
										pids = matchFound;
									}
									if(pids){
										var match = pids.match(/\d+/);
										var pidSelected = match[0];
										if (pid === pidSelected) {
											var sku = res.data.sku;
											var state = res.current_etsy_state;
											if(state == "edit"){
												var state = "inactive";
											}
											var listingId = res.listing_id;
											var result = statusResult;
											if (htmlclass == "error"){
												var result = '<p><span style="color:red;" id="upload_status_message_' + pid + '" class="error-resolve-msg' + htmlclass + '">' + result + '</span></p>';
											} else {
												var result = '<p><span style="color:green;" id="upload_status_message_' + pid + '" class="error-resolve-msg' + htmlclass + '">' + result + '</span></p>';
											}

											if(listingId){
												var viewOnEtsy = `<span style="display:block;"><a href="https://www.etsy.com/your/shops/${shopName}/listing-editor/edit/${listingId}" target="_blank" class="view-on-etsy">View on Etsy</a></span>`;
											}
											if (viewOnEtsy){
												var updatedData = [rowData[0], sku, state, result, viewOnEtsy].concat(rowData.slice(5));
											} else {
												var updatedData = [rowData[0], sku, state, result].concat(rowData.slice(4));
											}

											var row = dataTable.row(this.index());
											row.data(updatedData);
											dataTable.draw();
										}
									}
								});
							}
                    	}
					}
					jQuery('#uploaded-table').DataTable().destroy();
					var datatable = jQuery('#uploaded-table').DataTable({
						searching: true,
					});
					var customDivHTML = `
					<div class="etsy-filter" style="margin-right: 15px;">
						<label for="etsy-state-filter-label">Filter By Etsy State:</label>
						<select id="etsy-state-filter">
						<option value="">all</option>
						<option value="active">active</option>
						<option value="draft">draft</option>
						<option value="inactive">inactive</option>
						<option value="failed">failed</option>
						</select>
					</div>
					`;

					var parentDiv = document.getElementById("uploaded-table_filter");
					console.log(parentDiv, "in js 3");
					parentDiv.insertAdjacentHTML("afterbegin", customDivHTML);
					jQuery('#etsy-state-filter').on('change', function() {
						var selectedState = jQuery(this).val();
					  	datatable.column(2).search("^"+selectedState, true, false);
					  	datatable.draw();
				  	});
                }
            },
            error: function (res) {
                etcpf_AjaxCall = null;
                clearInterval(uploadfeedInterval);
                alert("Error");
            }
        });
    } else {
        return false;
    }
    e.preventDefault();
    return false;
});

let identifierUploads;
jQuery(document).on('click', '.relist-to-etsy-need-attention', async function (e) {
    e.preventDefault();
    t = this;
    identifierUploads = jQuery(this).attr('data-id');
	let [identifierUpload, feedId] = identifierUploads.split('-').map(item => item.trim());

    let c = confirm("Are you sure you want to relist this item. We didn't find this listing in etsy, but you can recheck to confirm. Continue Anyway ?");
    if (c == true) {
        if (etcpf_AjaxCall != null) {
            await new Promise(resolve => setTimeout(resolve, 3000));
        }
        etcpf_AjaxCall = jQuery.ajax({
            url: ajaxurl,
            type: 'post',
			dataType: 'json',
            data: {
                action: 'exportfeed_etsy',
                feedpath: ETCPF.cmdEtsyUploadFeed,
                security: ETCPF.ETCPF_nonce,
                itemId: identifierUpload,
				feed_id:feedId,
				uploadfailed: true,
                status: 'REUPLOAD',
            },
            success: function (res) {
                if (res) {
				   var trimUpload = identifierUpload.trim();
				   console.log(trimUpload);
				   var existingPTag = jQuery(`#${trimUpload}`);
					if (existingPTag.length) {
						existingPTag.html("<span style='color: green;'>Reupload Successful</span>");
					}
                }
            },
            error: function (res) {
                alert("Error");
            }
        });
    } else {
        return false;
    }
    e.preventDefault();
    return false;
});

jQuery(document).on('click', '.fetch-shipping-template', async function (e) {
	let loader = jQuery('#ajax-loader-cat-import');
	loader.show();
    e.preventDefault();
    t = this;
    let identifierUploads = jQuery(this).attr('data-id');
	console.log(identifierUploads);
	let [identifierUpload, feedId,id] = identifierUploads.split('-').map(item => item.trim());

	if (etcpf_AjaxCall != null) {
		await new Promise(resolve => setTimeout(resolve, 3000));
	}
	etcpf_AjaxCall = jQuery.ajax({
		url: ajaxurl,
		type: 'post',
		dataType: 'json',
		data: {
			action: 'exportfeed_etsy',
			feedpath: ETCPF.cmdEtsyProcessings,
			security: ETCPF.ETCPF_nonce,
			level: 11,
		},
		success: function (res) {
			loader.hide();
			if (res && res.shipping_data) {
				var container  = jQuery(`#${id}`);
                var selectOptions = '<select id="shippingProfileSelect-'+ identifierUpload +'">';
				selectOptions += '<option value="" disabled selected>Select Shipping Profile</option>'; // Non-clickable option
				jQuery.each(res.shipping_data, function (index, profile) {
					selectOptions += '<option value="' + profile.shipping_profile_id + '">' + profile.title + '</option>';
				});
				selectOptions += '</select>';

				container.html(selectOptions);

				jQuery("#shippingProfileSelect-" + identifierUpload).on("change", function() {
					loader.show();
                    var selectedValue = jQuery(this).val();
					console.log(selectedValue,feedId);
                    jQuery.ajax({
                        url: ajaxurl,
                        type: 'post',
                        dataType: 'json',
                        data: {
                            action: 'exportfeed_etsy',
							feedpath: ETCPF.cmdEtsyShippingUpdate,
							security: ETCPF.ETCPF_nonce,
                            selectedValue: selectedValue,
							feed_id:feedId
                        },
                        success: function (updateRes) {
							if(updateRes){
								loader.show();
								jQuery.ajax({
									url: ajaxurl,
									type: 'post',
									dataType: 'json',
									data: {
										action: 'exportfeed_etsy',
										feedpath: ETCPF.cmdProductUpdate,
										security: ETCPF.ETCPF_nonce,
										itemId: identifierUpload,
										uploadfailed: true,
										status: 'REUPLOAD',
									},
									success: function (res) {
										loader.hide();
										if (res) {
										var trimUpload = id.trim();
										var existingPTag = jQuery(`#${trimUpload}`);
										var existingSelectOption = jQuery(`#shipping-${identifierUpload}-${feedId}-${id}`);
											if (existingPTag.length || existingSelectOption.length ) {
												existingPTag.html("<span style='color: green;'>Uploaded Successfully</span>");
												existingSelectOption.html("");
											}
										} else {
											var trimUpload = id.trim();
											var existingPTag = jQuery(`#${trimUpload}`);
											var existingSelectOption = jQuery(`#shipping-${identifierUpload}-${feedId}-${id}`);
											if (existingPTag.length || existingSelectOption.length ) {
												existingPTag.html("<span style='color: red;'>Upload Failed</span>");
												existingSelectOption.html("");
											} else {
												alert("Error");
											}
											location.reload(true);
										}
									},
									error: function (res) {
										alert("Error in updating product");
										loader.hide();
										location.reload(true);
									}
								});
							} else {
								alert("Feed id doesn't exist!");
								loader.hide();
								location.reload(true);
							}
                        },
                        error: function (updateRes) {
                            alert("Feed doesn't exist! Please create a new feed using this product.");
							loader.hide();
							location.reload(true);
                        }
                    });
                });
			} else {
				alert("No Shipping Template Found in Etsy");
				loader.hide();
				location.reload(true);
			}
		},
		error: function (res) {
			alert("Error");
			loader.hide();
			location.reload(true);
		}
	});
    e.preventDefault();
    return false;
});

function updateProgressBar(progressValue) {
    var progressBar = jQuery('.progress-bar');
    progressBar.css("width", progressValue + "%").attr("aria-valuenow", progressValue);
}

function updateProgressText() {
	var totalProducts = jQuery('#total-products').val();
    var progressText = '';
    if (totalSuccessUploads + totalErrorUploads === totalProducts) {
        progressText = 'All products uploaded';
    } else {
        progressText = totalSuccessUploads + '/' + totalProducts + ' uploaded, ' + totalErrorUploads + ' failed';
    }

    // Update the text above the progress bar
    jQuery('#progress-text').text(progressText);
}

function etcpf_handleHtmlResponse(res, callback) {
    var pid = res.item_id;
    var prepare_data = jQuery.parseJSON(res.data.prepared_data);
    var listing_id = res.listing_id;
    var state = res.current_etsy_state === "edit" ? "inactive" : res.current_etsy_state;
    var listing_upload_result = '';
	var failed_reason = res.failed_reason;
	var totalProducts = jQuery('#total-products').val();
	var shopName = jQuery("#shop_name").val();
	var error_uploading = 0;
	var success_uploading = 0;
	console.log(res)
	if (failed_reason && failed_reason.toLowerCase().includes("error") ||
		(res.variation_result && (
			res.variation_result === 'MORE_THAN_TWO_VARIATION_ATTRIBUTES' ||
			res.variation_result.includes('{"error":"There was a problem with \\/price : must be above min price $0.20 USD"}') ||
			res.variation_result.includes('{"error":"All combinations of property values must be supplied."}')
		))
	) {
		error_uploading += 1;
		totalErrorUploads += 1;
	} else if(failed_reason && failed_reason.toLowerCase().includes("this product is not found in your etsy shop. want to re-upload it ?")){
		error_uploading += 1;
		totalErrorUploads += 1;
	} else {
        totalSuccessUploads += 1;
	}
	updateProgressBar((totalSuccessUploads + totalErrorUploads) * 100 / totalProducts);
    updateProgressText();
    if (listing_id && (res.hasOwnProperty('failed_reason') == true && res.failed_reason == null)) {
        var img = null;
        var status = 'Uploaded Successfully';
        if (res.updatetask == true) {
            status = 'Updated Successfully';
        }
        var htmlclass = "etsy-success";
		if(res.failed_reason){
			var status = 'Update Failed: ';
			var listing_upload_result = res.failed_reason;
			var listing_upload_result = listing_upload_result.replace('/', '');
			var htmlclass = 'error';
		}

		if (res.variation_result && res.variation_result.trim().includes('"error":')) {
			status = 'Update Failed: ';
			var htmlclass = "error";
			var check = true;
		}
		if (res.variation_result === 'MORE_THAN_TWO_VARIATION_ATTRIBUTES' ) {
			status = 'Update Failed: ';
			var htmlclass = "error";
		}

    } else {
        var img = "alert.png";
        if (listing_id) {
            var status = 'Update Failed: ';
        } else {
            var status = 'Upload Failed: ';
        }
        listing_upload_result = res.failed_reason;
		if (listing_upload_result?.includes('Bad Request')) {
			var jsonPart = listing_upload_result.split('Bad Request: ')[1];
			try {
				var errorData = JSON.parse(jsonPart);
				console.log(errorData);

				if (Array.isArray(errorData) && errorData.length > 0) {
					var firstError = errorData[0];

					if (firstError.type === 'invalid_characters') {
						var sanitizedPath = firstError.path.replace(/\//g, '');
						var listing_upload_result = sanitizedPath + ' ' + firstError.message;
					} else {
						var listing_upload_result = "An error occurred: " + firstError.path + firstError.message;
					}
				} else {
					if (typeof errorData === 'object' && errorData !== null) {        
						var sanitizedPath = errorData.error.replace(/\//g, '');
						var listing_upload_result = sanitizedPath;
					} else {
						console.log("Unexpected error response format");
					}
				}
			} catch (error) {
				console.log("Error parsing JSON:", error);
			}
		}
        var htmlclass = "error";
    }
    if (img !== null) {
        var current_img = jQuery("#error_image_" + pid).find("img").attr("src");
        if (img == 'alert.png') {
            if (current_img) {
                img = current_img.replace("tick.png", img);
            } else {
                img = null;
            }
        } else {
            img = current_img.replace("alert.png", img);
        }
        jQuery("#error_image_" + pid).find("img").attr("src", img);
    }
	var variationResultHTML = '';
    if (res.variation_result) {
		let variationResultObj;

		try {
			variationResultObj = JSON.parse(res.variation_result);
		} catch (error) {	
			variationResultObj = res.variation_result;
		}

		if (res.variation_result === 'MORE_THAN_TWO_VARIATION_ATTRIBUTES') {
            variationResultHTML += '<br><span style="color: red;">You might have more than two attributes for this product and parent product is only uploaded. Please upload using Upload variations combined to one main variation.</span>';
		} else if ( res.variation_result.includes('{"error":"There was a problem with \\/price : must be above min price $0.20 USD"}')) {
            variationResultHTML += '<br><span style="color: red;"> Price of your product must be greater than $0.2 USD</span>';
		} else if (res.variation_result.includes('{"error":"There was a problem with \/quantity : cannot be greater than 999"}')){
			variationResultHTML += '<br><span style="color: red;"> Product Quantity must be less than 999.</span>';
		} else if ( res.variation_result.includes('{"error":"All combinations of property values must be supplied."}')) {
            variationResultHTML += '<br><span style="color: red;">Please make sure that all value of attributes are present in variation before uploading to Etsy.</span>';
		} else if ( res.variation_result.includes('{\"error\":\"No products supplied\"}')){
			variationResultHTML += '<br><span style="color: red;">Please make sure that prices are non-empty for variation products.</span>';
		} else if(variationResultObj.error === "Expected float value for 'price' (got string)."){
			variationResultHTML += '<br><span style="color: red;">Please make sure that you are using correct variation upload type.</span>';
		} else {
            variationResultHTML += '<br>' + res.variation_result;
        }
    } else if(check){
		if ( res.data.error_message.includes('{\"error\":\"No products supplied\"}')){
			variationResultHTML += '<br><span style="color: red;">Please make sure that prices are non-empty for variation products.</span>';
		} else if ( res.error_message.includes('{\"error\":\"Expected float value"}')){
			variationResultHTML += '<br><span style="color: red;">Please make sure that you are using correct variation upload type.</span>';
		}
	}
	status += (listing_upload_result ? listing_upload_result : '') + variationResultHTML;
    dataTable.rows().every(function (rowIdx, tableLoop, rowLoop) {
		var rowData = this.data(); // Get the data for the current row
		var pids = rowData['DT_RowId'];
		if(pids){
			var match = pids.match(/\d+/);
			var pidSelected = match[0];
			if (pid === pidSelected) {
				var sku = res.data.sku;
				var state = res.current_etsy_state;
				if(state == "edit"){
					var state = "inactive";
				}
				var result = status;
				var listingId = res.listing_id;
				if (htmlclass == "error"){
					var result = '<p><span style="color:red;" id="upload_status_message_' + pid + '" class="error-resolve-msg' + htmlclass + '">' + result + '</span></p>';
				} else {
					var result = '<p><span style="color:green;" id="upload_status_message_' + pid + '" class="error-resolve-msg' + htmlclass + '">' + result + '</span></p>';
				}

				if(listingId){
					var viewOnEtsy = `<span style="display:block;"><a href="https://www.etsy.com/your/shops/${shopName}/listing-editor/edit/${listingId}" target="_blank" class="view-on-etsy">View on Etsy</a></span>`;
				}
				if (viewOnEtsy){
					var updatedData = [rowData[0], sku, state, result, viewOnEtsy].concat(rowData.slice(5));
				} else {
					var updatedData = [rowData[0], sku, state, result].concat(rowData.slice(4));
				}

				var row = dataTable.row(this.index());
				row.data(updatedData);

				dataTable.draw();
			}
		}
	});

    callback(null, true);

}
let productImportCount = 0;
let failedImportCount=0;
function etcpf_handleHtmlResponseImport(res, callback){
    // Check if the response was successful
    if (res.success) {
        productImportCount++; // Increase product count by 1
        document.getElementById("success-import").innerHTML = `${productImportCount} product(s) Imported successfully.`;
    } else {
		failedImportCount++
		document.getElementById("results-import").innerHTML = `${failedImportCount} product(s) Import failed.`;
	}

    // Execute the callback function
    callback(null, true);
}

function etcpf_removeQueuelist() {
    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdEtsyProcessings,
            security: ETCPF.ETCPF_nonce,
            level: 'remove_queue_list'
        },
        success: function (res) {
            console.log(res);
        }
    });
}

function etcpf_colorVariation() {
    jQuery('.color-table').show();
    jQuery('.size-table').hide();
}

function etcpf_sizeVariation() {
    jQuery('.color-table').hide();
    jQuery('.size-table').show();
}

function etcpf_CheckPropertyPrice() {
    var $_on_property_value = jQuery("input[name='on_variation']:checked").val();
    var attribute_value = jQuery('td .' + $_on_property_value).html();
    var t = jQuery('.red').siblings("td.price-td").find("select");
    jQuery(t).each(function (index, value) {
        console.log(jQuery(value).val())

    });
}

function etcpf_showEditBox(selector, id, ecode) {
    jQuery(selector).closest('tbody').siblings().find("th.checkbox-cell input:checkbox").attr("checked", false);
    jQuery(selector).closest('tr').siblings().find("input[type=checkbox]").attr('checked', false);
    jQuery(selector).closest('tr').find("input[type=checkbox]").attr('checked', true);
    jQuery(".error-resolve-div-pep").hide();
    jQuery('#edit_product_' + id + '_' + ecode).show();
}

function etcpf_show_advanced_attr(selector) {
    jQuery('#attributeMappings').toggle();
    jQuery('#adv-sec-block').toggle();
    jQuery('.dashicons').toggleClass('dashicons-arrow-down').toggleClass('dashicons-arrow-up');
    jQuery('.adv-section .inside').toggle();
    jQuery('.inside.advance-sec-block').toggle();
}


jQuery(document).ready(function (e) {

    jQuery('.price-selection-select').on('change', function () {
        var $_on_property_value = jQuery("input[name='on_variation']:checked").attr('data-value');
        var thisid = this.id.split("-")[1];
        var globalValue = this.value;
        var $test = jQuery(this).parent().siblings().find($_on_property_value + '-' + thisid);
        var actual_selector = jQuery($test).selector;
        var $attribute_val = jQuery('#' + actual_selector).html();

        var t = jQuery('.' + $attribute_val).siblings("td.price-td").find("select");
        jQuery(t).each(function (index, value) {
            var $value_of_on_propery = jQuery(value).val(globalValue);
            if (jQuery(value).val() == null) {
                jQuery(value).append(jQuery('<option>', {
                    value: globalValue,
                    text: globalValue,
                    selected: 'selected'
                }));
            }
        });
    });

    jQuery('.sku-selection-select').on('change', function () {
        var $_on_property_value = jQuery("input[name='on_variation']:checked").attr('data-value');

        var thisid = this.id.split("-")[1];
        var globalValue = this.value;
        var $test = jQuery(this).parent().siblings().find($_on_property_value + '-' + thisid);

        var actual_selector = jQuery($test).selector;
        var $attribute_val = jQuery('#' + actual_selector).html();

        var t = jQuery('.' + $attribute_val).siblings("td.sku-td").find("select");
        jQuery(t).each(function (index, value) {

            var $value_of_on_propery = jQuery(value).val(globalValue);
            if (jQuery(value).val() == null) {
                jQuery(value).append(jQuery('<option>', {
                    value: globalValue,
                    text: globalValue,
                    selected: 'selected'
                }));
            }

        });
    });

    jQuery('.quantity-selection-select').on('change', function () {
        var $_on_property_value = jQuery("input[name='on_variation']:checked").attr('data-value');

        var thisid = this.id.split("-")[1];

        var globalValue = this.value;
        var $test = jQuery(this).parent().siblings().find($_on_property_value + '-' + thisid);

        var actual_selector = jQuery($test).selector;
        var $attribute_val = jQuery('#' + actual_selector).html();

        var t = jQuery('.' + $attribute_val).siblings("td.quantity-td").find("select");
        jQuery(t).each(function (index, value) {
            jQuery(value).attr("value", globalValue);
            var $value_of_on_propery = jQuery(value).val(globalValue);
            if (jQuery(value).val() == null) {
                jQuery(value).append(jQuery('<option>', {
                    value: globalValue,
                    text: globalValue,
                    selected: 'selected'
                }));
            }
        });
    });

    jQuery('.quantity-selection-input').on("input", function () {
        var $_on_property_value = jQuery("input[name='on_variation']:checked").attr('data-value');

        var thisid = this.id.split("-")[1];

        var globalValue = this.value;
        var $test = jQuery(this).parent().siblings().find($_on_property_value + '-' + thisid);

        var actual_selector = jQuery($test).selector;
        var $attribute_val = jQuery('#' + actual_selector).html();

        var t = jQuery('.' + $attribute_val).siblings("td.quantity-td").find("input");
        jQuery(t).each(function (index, value) {
            jQuery(value).attr("value", globalValue);
            var $value_of_on_propery = jQuery(value).val(globalValue);
            // if(jQuery(value).val()==null){
            //    jQuery(value).append(jQuery('<option>', {
            //        value: globalValue,
            //        text: globalValue,
            //        selected : 'selected'
            //    }));
            // }
        });
    });

    jQuery('.on-property-attribute').on('change', function () {
        jQuery('#variationForm')[0].reset();
        jQuery('.quantity-selection-input').val('');
        jQuery('.price-selection-select').val('');
        jQuery('.sku-selection-select').val('');
        jQuery('.quantity-selection-select').val('');
        jQuery(this).attr('checked', true);
    });

    var $_on_property_value = jQuery("input[name='on_variation']:checked").val();

});

function etcpf_closemanagefeedblock() {
    jQuery(".manage-feed-block").hide();
}

function etcpf_doSelectFeed() {
    jQuery.ajax({
        type: "post",
        url: ajaxurl,
        data: {
            feedType: jQuery('#selectFeedType').val(),
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdSelectFeed,
            security: ETCPF.ETCPF_nonce,

        },
        success: function (res) {
            etcpf_googleParseSelectFeedChange(res)
        }
    });
}

/* Error Resolve Javascript code Started */
function etcpf_show_advanced_attr(selector) {
    jQuery('#attributeMappings').toggle();
    jQuery('#adv-sec-block').toggle();
    jQuery('.dashicons').toggleClass('dashicons-arrow-down').toggleClass('dashicons-arrow-up');
    jQuery('.adv-section .inside').toggle();
    jQuery('.inside.advance-sec-block').toggle();
}

function etcpf_showfield(identifiers) {
    // jQuery('#' + identifiers).addClass('currentdiv');
    jQuery('#' + identifiers).toggle();
    jQuery(".advance_command_class").not("#" + identifiers).hide();
    jQuery('tr#' + identifiers + ' textarea').focus();
}

function etcpf_resolveProductattributes(attributes) {
    jQuery('#').show();
    jQuery('#')
}

function etcpf_show_inner_table(value) {
    if (value == 'products') {
        jQuery('ol.inner-categories-table').show();
        jQuery('ol.inner-categories-table').prev().hide();
        jQuery('ol.inner-categories-table').next().hide();
    }

}

function etcpf_select_all_productschk(selector, pointer) {
    jQuery("#ajax-loader-cat-import").show();
    var checked = jQuery(pointer).attr("checked");
    if (checked == 'checked') {
        jQuery(pointer).parent().parent().parent().siblings().find("th.checkbox-cell input:checkbox").attr("checked", true);
        jQuery("#table_" + selector + " tbody td:first-child").find("input[type=checkbox]").attr('checked', true);
        jQuery('#table_' + selector + '-count-span').html(jQuery("#table_" + selector + " tbody td:first-child").find("input[type=checkbox]").length + ' items selected total');
        /*document.getElementById("#resolvation_value_"+selector).scrollIntoView();*/
        var position = jQuery(jQuery('#resolvation_value_' + selector)).offset().top;
        jQuery("body, html").animate({
            scrollTop: position
        }, 1000, 'linear');
    } else {
        jQuery("#table_" + selector + " tbody td:first-child").find("input[type=checkbox]").removeAttr('checked');
        jQuery('#table_' + selector + '-count-span').html('');
        jQuery(pointer).parent().parent().parent().siblings().find("th.checkbox-cell input:checkbox").attr("checked", false);
    }
    jQuery("#ajax-loader-cat-import").hide();
}

function etcpf_showproductresolutionfield($id) {
    jQuery(".product_attribute_table").removeClass('currentdiv');
    jQuery('#' + $id).addClass('currentdiv');
    jQuery('#' + $id).toggle();
    jQuery(".product_attribute_table").not(".currentdiv").hide();

}

function etcpf_ResolesubmitbuttonCall($id) {
    /*var table = jQuery('#table_' + $id);*/
    AllproductTable = jQuery('table#error-free-product-table').DataTable();
    jQuery("#ajax-loader-cat-import").show();
    var feedid = jQuery('#feedidinput').val();
    var inputValue = jQuery('#resolvation_value_' + $id).val();
    var error_code = jQuery('#resolvation_value_' + $id).data('error_code');
    /* Validate before keeping records */
    var validate = etcpf_validateValueAssigned(error_code, inputValue);
    if (validate == false) {
        jQuery("#ajax-loader-cat-import").hide();
        return false;
    }
    var tabledata = jQuery('#table_' + $id + ' > tbody');
    /*var $tablerowperpage = jQuery('#table_'+$id).find('tbody').find('tr');*/
    var product_id = [];
    var dtable = jQuery('table#table_' + $id).DataTable();
    tabledata.find('input[type=checkbox]:checked').each(function (i, data) {
        product_id.push(data.value);
    });
    var productcount = product_id.length;
    var previouslyresolvedproducts = jQuery('#resolved-products-rpc').html();
    var newpcount = parseInt(productcount) + parseInt(previouslyresolvedproducts);
    var initialerrorp = jQuery('#initial-error-product').html();
    var newremainingp = parseInt(initialerrorp) - parseInt(productcount);
    jQuery('#initial-error-product').html(newremainingp);
    if (parseInt(newremainingp) <= 0) {
        jQuery('#error-product-table').hide();
    }
    var totalP = jQuery('#total-product-count').html();
    if (parseInt(totalP) >= parseInt(newpcount)) {
        jQuery('#resolved-products-rpc').html(newpcount);
        jQuery('#initial-error-product').html(newremainingp);
    }
    jQuery("#ajax-loader-cat-import").show();
    if (product_id.constructor == Array) {
        jQuery.ajax({
                type: 'POST',
                url: ajaxurl,
                dataType: 'json',
                data: {
                    action: 'exportfeed_etsy',
                    feedpath: ETCPF.cmdResolveFeed,
                    security: ETCPF.ETCPF_nonce,
                    product_ids: product_id,
                    feed_id: feedid,
                    attribute_code: error_code,
                    attribute_value: inputValue
                },
                success: function (res) {
                    jQuery("#gif-message-span").html("Value successfully set. Now removing resolved products from errors");
                    jQuery("#ajax-loader-cat-import").hide();
                    tabledata.find('input[type=checkbox]:checked').each(function (i, data) {
                        dtable.row(jQuery(this).closest('tr'))
                            .remove()
                            .draw();
                        let pid = data.value;
                        shitTd = AllproductTable.cell('td#aetsmtd_' + pid);
                        var data = shitTd.data();
                        var tempHTml = jQuery(data).find('#li' + '_' + pid + '_' + error_code).siblings().html();
                        var parentHtml = "";
                        /*Make Html Dom Here*/
                        var checksiblings = jQuery(data).find('#li' + '_' + pid + '_' + error_code).siblings().length;
                        if (parseInt(checksiblings) > 0) {
                            console.log("Sibling exists");
                        } else {
                            shitTd.data('<td style="color: green;">Resolved</td>');
                        }

                    });
                    var totalleftrows = dtable.rows().count();
                    if (totalleftrows == 0) {
                        location.reload();
                    } else {
                        jQuery('#table_' + $id).find("input[type=checkbox]").attr('checked', false);
                    }
                    /*var $html = res.html;
                    jQuery($html).each(function (i,value) {
                        var tabletrhtml = '<tr><td>'+value.p_name+'</td><td>'+value.sku+'</td><td>'+value.prod_categories+'</td><td style="color:green;">'+value.message+'</td></tr>';
                        jQuery('#error-resolved-product-table').find('tbody').append(tabletrhtml);
                    });*/
                    jQuery('#select_all_products_' + $id).attr('checked', false);
                    jQuery("#ajax-loader-cat-import").hide();
                    let html = res.remaining_errors + ' has same error. <a' +
                        'onclick="return etcpf_SelectBulkResolutionofecode(' + error_code + ')"' +
                        'style="cursor: pointer;"' +
                        'class="' + error_code + '">Resolve in bulk</a>';
                    jQuery('.resolve-error-in-bluk-' + error_code).html(html);
                },
                error: function (res) {
                    jQuery("#ajax-loader-cat-import").hide();
                    console.log(res);
                }
            }
        );
    }

}

function etcpf_AssignProductValueinWoo(selector, pid, ecode, feed_id) {
    AllproductTable = jQuery('table#error-free-product-table').DataTable();
    shitTd = AllproductTable.cell('td#aetsmtd_' + pid);
    var data = shitTd.data();
    var tempHTml = jQuery(data).find('#li' + '_' + pid + '_' + ecode).siblings().html();
    var parentHtml = "";
    /*Make Html Dom Here*/
    var checksiblings = jQuery(data).find('#li' + '_' + pid + '_' + ecode).siblings().length;
    assignedtable = jQuery('table#table_' + ecode).DataTable();
    var ProductVal = jQuery('#edit_product_' + pid + '_' + ecode + ' input').val();
    var validate = etcpf_validateValueAssigned(ecode, ProductVal);
    if (validate == false) {
        return false;
    }
    jQuery("#ajax-loader-cat-import").show();
    jQuery.ajax({
        type: 'POST',
        url: ajaxurl,
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdResolveProcess,
            security: ETCPF.ETCPF_nonce,
            pid: pid,
            error_code: ecode,
            value: ProductVal,
            feedID: feed_id,
            perform: 'AssignProductValueinWoo'
        },
        success: function (res) {
            if (res.status == true) {
                var shitTd = AllproductTable.cell('td#aetsmtd_' + pid);
                if (res.contains_errors == false) {
                    if (res.all_product_resolved && res.all_product_resolved == true) {
                        location.reload();
                        return;
                    }
                    var resultingCount = parseInt(jQuery("#total-product-count").html()) - 1;
                    jQuery("#total-product-count").html(resultingCount);
                }
                if (parseInt(checksiblings) > 0) {
                    console.log("Sibling exists");
                } else {
                    shitTd.data('<td style="color: green;">Resolved</td>');
                }
                jQuery("#ajax-loader-cat-import").hide();
                jQuery(selector).html("Error Solved").delay(200).fadeOut('slow', function () {
                    assignedtable.row(jQuery(selector).closest('tr'))
                        .remove()
                        .draw();
                    var $eCount = parseInt(jQuery("#initial-error-product").html()) - 1;
                    jQuery("#initial-error-product").html($eCount);
                });
                var totalleftrows = assignedtable.rows().count();
                if (parseInt(totalleftrows) == 0) {
                    location.reload();
                }
                return;
            }
            jQuery("#ajax-loader-cat-import").hide();
        },
        error: function (res) {
            console.log(res);
        }
    });
}

var etcpf_validateValueAssigned = function (ecode, value) {
    switch (parseInt(ecode)) {
        case 5201:
            /* Check value */
            return true;
            break;

        case 5202:
            /* Check value */
            if (!etcpf_isInt(value) && !etcpf_isFloat(value)) {
                alert("Regular price must be either int or flat value.eg:10,20.45,5 etc.");
                return false;
            } else {
                return true;
            }
            break;

        case 5203:
            /* Check value */
            if (!etcpf_isInt(value) && !etcpf_isFloat(value)) {
                alert("Sale price must be either int or flat value.eg:10,20.45,5 etc.");
                return false;
            } else {
                return true;
            }
            break;

        case 5204:
            /*Check value*/
            if (!etcpf_isInt(value)) {
                alert("Quantity must be integer value. eg: 10,20,30 etc.");
                return false;
            } else {
                return true;
            }

        default:
            return 'unchecked';            /*Return something in default*/
    }
};

function etcpf_isInt(n) {
    return Number(n).toString() === n.toString() && n % 1 === 0;
}

function etcpf_isFloat(n) {
    return Number(n).toString() === n.toString() && n % 1 !== 0;
}

function etcpf_AMWSCP_AssignProductValueinWooFromAllProductTab(selector, pid, ecode, feed_id) {
    g = selector;
    AllproductTable = jQuery('table#error-free-product-table').DataTable();
    ErrorTable = jQuery('table#table_' + ecode).DataTable();
    var ProductVal = jQuery('#product_value_' + pid + '_' + ecode).val();
    jQuery("#ajax-loader-cat-import").show();
    jQuery.ajax({
        type: 'POST',
        url: ajaxurl,
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdResolveProcess,
            security: ETCPF.ETCPF_nonce,
            pid: pid,
            feedID: feed_id,
            error_code: ecode,
            value: ProductVal,
            perform: 'AssignProductValueinWooFromAllProductTab'
        },
        success: function (res) {
            if (res.status == true) {
                ErrorTable.row('#row_' + pid + '_' + ecode).remove().draw();
                if (res.contains_errors == true) {
                    console.log("inside contains errors");
                    jQuery("#ajax-loader-cat-import").hide();
                    jQuery("#li_" + pid + '_' + ecode).html("Resolved").delay(200).fadeOut('slow', function () {
                        jQuery("#li_" + pid + '_' + ecode).remove();
                    });
                    var $eCount = parseInt(jQuery("#initial-error-product").html()) - 1;
                    jQuery("#initial-error-product").html($eCount);
                    jQuery("#allproduct_" + pid + " ul").children().first().children('div').show();
                } else {
                    jQuery("#ajax-loader-cat-import").hide();
                    jQuery(selector).closest('td').html("Resolved").delay(200, function () {
                        jQuery("#aetsmtd_" + pid).css({'color': 'green'});
                        var $eCount = parseInt(jQuery("#initial-error-product").html()) - 1;
                        jQuery("#initial-error-product").html($eCount);
                        if (res.all_product_resolved && res.all_product_resolved == true) {
                            location.reload();
                        }
                    });
                }
                jQuery("#ajax-loader-cat-import").hide();
                return;
            }
            jQuery("#ajax-loader-cat-import").hide();
        },
        error: function (res) {
            console.log('Error: ' + res);
        }
    });
}

function etcpf_fetchResolveSection(feed_id, pid, target) {
    jQuery("#ajax-loader-cat-import").show();
    jQuery.ajax({
        type: 'POST',
        url: ajaxurl,
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdResolveProcess,
            security: ETCPF.ETCPF_nonce,
            pid: pid,
            feedID: feed_id,
            perform: 'getdivHtmlOfPArticularProduct'
        },
        success: function (res) {
            jQuery('#allproduct_' + pid).html(res.html);
            jQuery(".error-resolve-div-pep").hide();
            jQuery("#allproduct_" + target).show();
            jQuery("#allproduct_" + target + " ul").children().first().children('div').show();
            jQuery("#ajax-loader-cat-import").hide();
            //return res;
        },
        error: function (res) {
            return res;
        }

    });
}

function etcpf_SelectBulkResolutionofecode(code) {
    jQuery('.error-products').trigger('click');
    jQuery('#' + code).trigger('click');
}

function etcpf_view_all(feed_id) {
    jQuery('.view-all').addClass('active');
    jQuery('.view-all').siblings('a').removeClass('active');
    jQuery('.main-table').hide();
    jQuery("#all-product-div").show();
    jQuery("#error-free-product-table_wrapper").show();
    jQuery('#error-free-product-table').show();

}

function etcpf_showResolvedProducts() {
    jQuery('.selected-products').addClass('active');
    jQuery('.selected-products').siblings('a').removeClass('active');
    jQuery('.main-table').hide();
    jQuery('#error-resolved-product-table').show();
}

function etcpf_error_products() {
    jQuery("#error-free-product-table_wrapper").hide();
    jQuery('.main-table').hide();
    jQuery('.error-products').siblings('a').removeClass('active');
    jQuery('#error-product-table').show();
    jQuery('.error-products').addClass('active');
    var initialerrorp = jQuery('#initial-error-product').html();
    if (parseInt(initialerrorp) <= 0) {
        jQuery('#all-resolved-table').show();
        jQuery('#no-error-popup-modal').show();
    }
}

function etcpf_ClearDataFromDb(pointer, pid, error_code) {
    jQuery('#edit_product').slideDown('slow');
    event.preventDefault();
    alert("While editing in product, please make sure you review in variation product too. Thanks.");
    jQuery.ajax({
        type: 'POST',
        url: ajaxurl,
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.cmdResolveProcess,
            security: ETCPF.ETCPF_nonce,
            pid: pid,
            error_code: error_code,
            perform: 'ClearDataFromDb'
        },
        success: function (res) {
            if (res.success == true) {
                window.open(pointer.href, '_blank');
                location.reload();
            }

        },
        error: function (res) {
            console.log(res);
        }
    });
}


/* Custom Feed creation Process for Etsy */

var etcpf_GetcustomFeed = function (args) {
    event.preventDefault();
    jQuery('#feed-error-display').html('');
    let SelectedProducts = JSON.parse(sessionStorage.getItem('Customfeedselectedproducts'));
    if ( Object.keys(SelectedProducts.products).length === 0) {
        jQuery('#feed-error-display').html("Please select the product(s) you want to list to Etsy.");
        return 0 ;
    }
	let customFeedUrl = window.location.href;
	const urlParams = new URLSearchParams(customFeedUrl.split('?')[1]);
	let id = urlParams.get('id');
	if(id === null){
		id = -1;
	}
    let filename = jQuery('#feed_filename_custom').val();
    let categories = sessionStorage.getItem('Customfeedcategorymap');
    let errorOccured = false;
    let shipping_template_id = jQuery('#custom-feed-shipping-template-id option:selected').val();
	var selectedOptionCustomFeed = jQuery('#custom-feed-shipping-template-id option:selected');
	var optionTextCustomFeed = selectedOptionCustomFeed.text();
	const variationProfileSelectCustom = document.getElementById('variation-profile-id-custom');
	const checkVariationProfileinWooCustom = document.getElementById('no-profile-message-custom');
	const checkVariationProfileCustom = document.getElementById('variation-upload-type');
	var variationUploadTypeCustom = jQuery('#variation-upload-type').find('option:selected').val();
	const checkValidMessageCustom = document.getElementById('feed-error-display');
	const selectedValuesCustom = getSelectedOptionIds();
	const verifyIfCustomProductionPartnerIsSelected = validateProductionPartnerSelection();
    // Processing profile select (custom feed)
    var processingProfileSelectCustom = document.getElementById('processing-profile-id');
    console.log(processingProfileSelectCustom);
	var productionPartnerLink = document.getElementById('production-partner-btn');
	var productionPartnerCreateText = document.getElementById("new-production-partner-text");

	if(productionPartnerLink || productionPartnerCreateText){
		jQuery('#feed-error-display').html("You must have atleast one Production Partner to create a listings. Please select production partner and proceed.");
		return;
	}
	
	if(!verifyIfCustomProductionPartnerIsSelected){
		jQuery('#feed-error-display').html("Please select production partner to proceed");
		return;
	}


	if( checkValidMessageCustom.style.display = "none"){
		checkValidMessageCustom.style.display = "block";
	}

    let allCategoriesSelected = true;
    jQuery(".production-basic-multiple1").each((key, item) => {
        if (!jQuery(item).val()) {
            allCategoriesSelected = false;
            return false;  // Break out of the loop if an empty value is found
        }
    });

    if (!allCategoriesSelected) {
        jQuery('#feed-error-display').html("Please select a category for each Etsy dropdown.");
        return;
    }
    if (!shipping_template_id) {
        jQuery('#feed-error-display').html("Please select the shipping profile!!");
        return;
    }
    // Require processing profile when list exists
    if (processingProfileSelectCustom) {
        var processingProfileIdCustom = jQuery('#processing-profile-id option:selected').val();
        if (!processingProfileIdCustom) {
            jQuery('#feed-error-display').html('Please select a processing profile.');
            return;
        }
    } else {
        jQuery('#feed-error-display').html('Please fetch processing profiles from Etsy first.');
        return;
    }
    
	// if ( ! (optionTextCustomFeed.includes("(calculated)") || optionTextCustomFeed.includes("(manual)") ) ) {
	// 	jQuery('#feed-error-display').html("Please refresh the shipping before proceeding");
	// 	return;
	// }

    if( !filename ) {
        jQuery('#feed-error-display').html("Please enter the name of your feed!!");
        return;
    }
	if(variationProfileSelectCustom.value ==="single" && checkVariationProfileinWooCustom ){
		jQuery('#feed-error-display').html("Please select variation profile type before uploading");
        return;
	}
	if(checkVariationProfileCustom){
		if(checkVariationProfileCustom.value == 0 && variationProfileSelectCustom.value ==="single" ){
			jQuery('#feed-error-display').html("Please select variation profile to proceed");
			return;
		}
	}

    if (errorOccured){
        return;
    }
    jQuery("#feed-message-display").html("Generating Feeds...");
    jQuery('#ajax-loader-cat-import').show();
	const ajaxCustomData = {
		action: 'exportfeed_etsy',
		feedpath: ETCPF.cmdGetcustomfeed_etsy,
		security: ETCPF.ETCPF_nonce,
		id:id,
		perform: 'index',
		filename: filename,
		shipping_template_id: shipping_template_id,
		variationProfileName: variationProfileSelectCustom.value,
		variationUploadType: variationUploadTypeCustom,
		products: JSON.stringify(SelectedProducts.products),
		categories: categories,
	}
    // Add selected processing profile id if present
    if (processingProfileSelectCustom && processingProfileSelectCustom.options && processingProfileSelectCustom.options.length > 0) {
        ajaxCustomData.processingProfileId = jQuery('#processing-profile-id option:selected').val();
    }
	if (verifyIfCustomProductionPartnerIsSelected) {
		ajaxCustomData.productionPartners = selectedValuesCustom;
	}
    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        dataType: 'json',
        data: ajaxCustomData,
        success: function (res) {
            if (res.data.status && res.data.status == 'success') {
                jQuery("#feed-message-display").html("Feed Generated Successfully. Please go to <a href='" + window.location.protocol + "//" + window.location.hostname + "/wp-admin/admin.php?page=etsy-export-feed-manage" + "'>manage</a> feed and click upload to upload the generated feeds.");
                location.replace(res.data.pagelink);
            } else {
                let color;
                if (res.data.type) {
                    color = etcpf_getColor(res.data.type);
                    if (color) {
                        jQuery("#feed-message-display").html(res.data.msg).css({'color': color});
                    } else {
                        jQuery("#feed-message-display").html(res.data.msg);
                    }
                } else {
                    jQuery("#feed-message-display").html(res.data.msg);
                }

            }
            jQuery('#ajax-loader-cat-import').hide();
        },
        error: function (res) {
            console.log("Error");
        }
    })
};

var etcpf_getColor = function (type) {
    let color;
    switch (type) {
        case 'info':
            color = '#F9800F';
            break;

        case 'warning':
            color = 'warning';
            break;

        default:
            color = '#ffffff';
            break;
    }

    return color;
};

let feed_ids;
let ajaxRequest = null;
let selectedFeeds;
let updatedFeeds = 0;
let updateInterval;

function etcpf_updateAllFeeds() {
    let etcpf_manage_table_body = jQuery("#etcpf_manage_table_originals");
    feed_ids = [];
    etcpf_manage_table_body.find('input:checkbox').each(function (i, data) {
        if (this.checked) {
            let checked_feed_id = jQuery(this).parent().parent().find('.cpf_hidden_feed_id').val();
            if (typeof checked_feed_id !== 'undefined')
                feed_ids.push(checked_feed_id);
        }
    });

    selectedFeeds = feed_ids.length;
    let textspan = jQuery('#gif-message-span');
    textspan.text("preparing update...");
    if (selectedFeeds > 2) {
        jQuery('#gif-message-span-for-more-than-one-feed')
            .text('You are updating ' + selectedFeeds + ' feeds. This may take some time, please do not navigate away from this page');
    } else {
        jQuery('#gif-message-span-for-more-than-one-feed').text("Refreshing changes, please wait....");
    }
    updateInterval = setInterval(function () {
        etcpf_feedUpdateJsCron();
    }, 500)
}

function etcpf_feedUpdateJsCron() {
    let textspan = jQuery('#gif-message-span');
    if (feed_ids.length > 0) {
        if (ajaxRequest == null) {
            updatedFeeds += 1;
            textspan.text("updating " + updatedFeeds + " of " + selectedFeeds);
            let currentId = feed_ids.pop();
            ajaxRequest = jQuery.ajax({
                type: "post",
                url: ajaxurl,
                data: {
                    action: 'exportfeed_etsy',
                    feedpath: ETCPF.cmdUpdateAllFeeds,
                    security: ETCPF.ETCPF_nonce,
                    feed_id: currentId
                },
                success: function (res) {
                    ajaxRequest = null;
                },
                error: function (err) {
                    ajaxRequest = null;
                }
            });
        }
    } else {
        updatedFeeds = 0;
        clearInterval(updateInterval);
        textspan.text("Update Completed").css({'color': 'green'});
        jQuery('#gif-message-span-for-more-than-one-feed').text("Refreshing changes, please wait....");
        setTimeout(function (e) {
            location.reload();
        }, 200);
    }
}

var etcpf_globalAjax = function (selector, payload, callback) {
    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        dataType: 'json',
        data: payload,
        success: function (res) {
            if (res) {
                callback(null, res.data);
            } else {
                callback(null, null);
            }
        },
        error: function (res) {
            callback(res, null);
        }
    });
};

jQuery(document).on('click', '#target-signlevariation-submit', function (event) {
    event.preventDefault();
    jQuery("[name='attributes[]']").each(function (index, data) {
        console.log(jQuery(this).attr('data-position'))
    });
    let payload = {
        action: 'exportfeed_etsy',
        feedpath: ETCPF.cmdsinglevariationpreparation,
        security: ETCPF.ETCPF_nonce,
        data: jQuery("form").serialize(),
        perform: 'set',
    };
    etcpf_globalAjax(this, payload, function (error, data) {
        if (error) {
            console.log(error);
        } else {
            console.log(data);
        }
    });
});

var etcpf_getCategoriesSelected = function () {
    return {'cat': {'clothing': 'hoodies'}};
};
/*Custom Feed creation Procerss Ends*/

jQuery(document).ready(function () {
    if (jQuery('div.wrap').find('div').hasClass('error-display-message')) {
        jQuery("<div id='etcpf_cboxOverlay' style='opacity: 0.9;cursor: pointer;visibility: visible;'></div>").insertBefore(".error-display-message");
    } else {
        return false;
    }

});
/*-----Error pop-up-----*/
jQuery(window).load(function () {
    jQuery("#myBtn").click(function () {
        jQuery('#no-error-popup-modal').show();
    });
    jQuery('.close').click(function () {
        jQuery('#no-error-popup-modal').hide();
    });
});
/* Error Resolved Javascript Ended */

var etcpf_peekListingVariations = function (product_id, numberOfColumn) {
    if (window.etcpf_listing_variation_drp == product_id) {
        window.etcpf_listing_variation_drp = 0;
        jQuery('.etcpf_listing-variation-drp').remove();
        return;
    } else if (window.etcpf_listing_variation_drp > 0) {
        window.etcpf_listing_variation_drp = 0;
        jQuery('.etcpf_listing-variation-drp').remove();
    }
    jQuery('#etcpf-gif-loader-' + product_id).show();
    let html = '';
    let payload = {
        action: 'exportfeed_etsy',
        feedpath: ETCPF.cmdpeekListingVariations,
        security: ETCPF.ETCPF_nonce,
        product_id: product_id
    };
    etcpf_globalAjax(this, payload, function (error, data) {
        if (error || data == null || data.length == 0) {
            html = `
                <tr id="variation-drp-${product_id}" class="etcpf_listing-variation-drp" 
                    style="padding:5px; border: #ccc solid 1px !important; background-color: #fff;">
                    <td colspan="${numberOfColumn}">
                        Data not found.
                    </td>
                </tr>
            `;
            jQuery('.etcpf_gif_loader').hide();
        } else {
            variant_data_html = '';
            let variation_attributes_html = '';
            data.forEach(datum => {
                if (datum.variation_attributes.length > 0) {
                    variation_attributes_html = '';
                    let variation_attributes = JSON.parse(datum.variation_attributes);
                    for (var key in variation_attributes) {
                        variation_attributes_html += `<div><b>${key}</b>: ${variation_attributes[key]}</div>`;
                    }
                } else {
                    variation_attributes_html = '';
                }
                variant_data_html += `
                    <tr>
                        <td>${datum.sku || ''}</td>
                        <td>${datum.quantity}</td>
						<td>${datum.price ? datum.price : 0.00}</td>
						<td>${datum.sale_price ? datum.sale_price : 0.00}</td>
                        <td>${variation_attributes_html}</td>
                    </tr>
                `;
            });
            html = `
				<tr id="variation-drp-${listing_id}" class="etcpf_listing-variation-drp">
					<td colspan="${numberOfColumn}">
						<div class="scrollable-table-container">
							<table id="etcpf_listing-variation_drp_table"
								class="wp-list-table widefat fixed striped table-view-list products display nowrap" style="table-layout: auto;">
								<thead>
									<tr>
										<th>SKU</th>
										<th>Quantity</th>
										<th>Price</th>
										<th>Attributes</th>
									</tr>
								</thead>
								<tbody>
								${variant_data_html}
								</tbody>
							</table>
						</div>
					</td>
				</tr>
            `;
            jQuery('.etcpf_gif_loader').hide();
        }
        window.etcpf_listing_variation_drp = product_id;
        jQuery('#variation-drop-' + product_id).parent().parent().after(html);
        jQuery('#etcpf_listing-variation_drp_table').DataTable({
            paging: false,
            searching: false,
            bInfo: false,
        });
    })
    return;
}

var importToWooCommerce = function (listing_ids) {
    jQuery('#ajax-loader-cat-import-woocommerce-import').show();
    
    jQuery.ajax({
        url: ajaxurl, // Use the localized AJAX URL
        method: 'post',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.handleImportProductFromEtsy,
            security: ETCPF.ETCPF_nonce,
			status: 'fetchAllListingIds',
            listing_ids: listing_ids
        },
		success: function (items) {
			items = JSON.parse(items);
            LISTINGIDS = items.data;
            if (LISTINGIDS.length > 0) {
				etcpf_runJsCronForImport('START');
            }
        },

        error: function (res) {
			console.log(res)
            console.log("Error");
        }
    });
};
LISTINGIDS = null;

var deleteFromEtsy = function (listing_ids) {
	jQuery('#ajax-loader-cat-woo').show();
    jQuery('#ajax-loader-cat-delete-woocommerce').show();

	jQuery.ajax({
        url: ajaxurl, // Use the localized AJAX URL
        method: 'post',
        data: {
            action: 'exportfeed_etsy',
            feedpath: ETCPF.handleDeleteEtsyProduct,
            security: ETCPF.ETCPF_nonce,
            listing_ids: listing_ids
        },
        success: function(response) {
            // Hide the loader
			let responseJson = JSON.parse(response);
			console.log(responseJson);

            // Check if the response indicates success
            if (responseJson.success) {
                // Reload the page on success
				alert(responseJson.message);
                window.location.reload();
            } else {
                // Handle the case where success is false
				let responseMessage = JSON.parse(response);
                let message = responseMessage.message || 'An unexpected error occurred.';
                alert(message); // Display the message
				window.location.reload();
            }
        },
        error: function(xhr, status, error) {
            // Hide the loader
            jQuery('#ajax-loader-cat-import-woocommerce').hide();

            // Display a generic error message
            alert('An error occurred: ' + error);
            console.log('AJAX error:', status, error); // Log error details for debugging
        }
    });
}

var deleteFromWooCommerce = function (item_ids) {
    jQuery('#ajax-loader-cat-import-woocommerce-delete').show();
	jQuery.ajax({
		url:ajaxurl,
		method:'post',
		data : {
			action: 'exportfeed_etsy',
			feedpath:ETCPF.deleteFromWooCommerce,
			security: ETCPF.ETCPF_nonce,
			item_ids: item_ids,
		},
		success: function(response){
			let responseJson = JSON.parse(response);
			if (responseJson.success) {
                // Reload the page on success
                window.location.reload();
            } else {
                // Handle the case where success is false
				let responseMessage = JSON.parse(response);
                let message = responseMessage.message || 'An unexpected error occurred.';
                alert(message); // Display the message
				window.location.reload();
            }
		},
		error: function (err) {
			// Hide the loader
            jQuery('#ajax-loader-cat-import-woocommerce-delete').hide();

            // Display a generic error message
            alert('An error occurred: ' + error);
            console.log('AJAX error:', status, error); // Log error details for debugging
		}
	});
};

var etcpf_peekListingVariationsEtsy = function (listing_id, numberOfColumn) {
    if (window.etcpf_listing_variation_drp == listing_id) {
        window.etcpf_listing_variation_drp = 0;
        jQuery('.etcpf_listing-variation-drp').remove();
        return;
    } else if (window.etcpf_listing_variation_drp > 0) {
        window.etcpf_listing_variation_drp = 0;
        jQuery('.etcpf_listing-variation-drp').remove();
    }
    jQuery('#ajax-loader-cat-variation').show();
    let html = '';
    let payload = {
        action: 'exportfeed_etsy',
        feedpath: ETCPF.cmdpeekListingVariationsFromEtsy,
        security: ETCPF.ETCPF_nonce,
        listing_id: listing_id
    };
    etcpf_globalAjax(this, payload, function (error, data) {
        if (error || data == null || data.length == 0) {
            html = `
                <tr id="variation-drp-${listing_id}" class="etcpf_listing-variation-drp" 
                    style="padding:5px; border: #ccc solid 1px !important; background-color: #fff;">
                    <td colspan="${numberOfColumn}">
                        Data not found.
                    </td>
                </tr>
            `;
            jQuery('.etcpf_gif_loader').hide();
			jQuery('#ajax-loader-cat-variation').hide();
        } else {
            variant_data_html = '';
            let variation_attributes_html = '';
            data.forEach(datum => {
				console.log(datum);
				variation_attributes_html = '';
				let variation_attributes = JSON.parse(datum.property_name_values);
				console.log(variation_attributes);
				for (var key in variation_attributes) {
					variation_attributes_html += `<div><b>${key}</b>: ${variation_attributes[key]}</div>`;
				}

                variant_data_html += `
                    <tr>
                        <td>${datum.sku || ''}</td>
                        <td>${datum.quantity}</td>
						<td>${datum.price ? datum.price : 0.00}</td>
                        <td>${variation_attributes_html}</td>
                    </tr>
                `;
            });
            html = `
			<tr id="variation-drp-${listing_id}" class="etcpf_listing-variation-drp">
				<td colspan="${numberOfColumn}">
					<div class="scrollable-table-container">
						<table id="etcpf_listing-variation_drp_table-1"
							class="wp-list-table widefat fixed striped table-view-list products display nowrap" style="table-layout: auto;">
							<thead>
								<tr>
									<th>SKU</th>
									<th>Quantity</th>
									<th>Price</th>
									<th>Attributes</th>
								</tr>
							</thead>
							<tbody>
							${variant_data_html}
							</tbody>
						</table>
					</div>
				</td>
			</tr>
            `;
			jQuery('#ajax-loader-cat-variation').hide();
        }
        window.etcpf_listing_variation_drp = listing_id;
        jQuery('#variation-drop-' + listing_id).parent().parent().after(html);
        jQuery('#etcpf_listing-variation_drp_table-1').DataTable({
            paging: false,
            searching: false,
            bInfo: false,
        });
    })
    return;
}
var etcpf_peekListingVariationsEtsySKU = function (listing_id, skus, numberOfColumn) {
    if (window.etcpf_listing_variation_drp == listing_id) {
        window.etcpf_listing_variation_drp = 0;
        jQuery('.etcpf_listing-variation-drp').remove();
        return;
    } else if (window.etcpf_listing_variation_drp > 0) {
        window.etcpf_listing_variation_drp = 0;
        jQuery('.etcpf_listing-variation-drp').remove();
    }
    jQuery('#ajax-loader-cat-variation').show();
    let html = '';
    let payload = {
        action: 'exportfeed_etsy',
		skus: skus,
        feedpath: ETCPF.cmdpeekListingVariationsFromEtsySKU,
        security: ETCPF.ETCPF_nonce,
        listing_id: listing_id
    };
    etcpf_globalAjax(this, payload, function (error, data) {
        if (error || data == null || data.length == 0) {
            html = `
                <tr id="variation-drp-${listing_id}" class="etcpf_listing-variation-drp" 
                    style="padding:5px; border: #ccc solid 1px !important; background-color: #fff;">
                    <td colspan="${numberOfColumn}">
                        Data not found. Please re-sync product from Etsy if you have made any changes on SKU.
                    </td>
                </tr>
            `;
            jQuery('.etcpf_gif_loader').hide();
			jQuery('#ajax-loader-cat-variation').hide();
        } else {
            variant_data_html = '';
            let variation_attributes_html = '';
            data.forEach(datum => {
				console.log(datum);
				variation_attributes_html = '';
				let variation_attributes = JSON.parse(datum.property_name_values);
				console.log(variation_attributes);
				for (var key in variation_attributes) {
					variation_attributes_html += `<div><b>${key}</b>: ${variation_attributes[key]}</div>`;
				}

                variant_data_html += `
                    <tr>
						<td>${variation_attributes_html}</td>
						<td>
							Stock: ${datum.quantity }
						</td>
						<td>
							SKU: ${datum.sku}
						</td>
						<td>
							${datum.sku_count_etsy !== undefined ? 
							`<div style="display:flex; align-items:center; gap:10px;"><div class="view-on-etsy-inventory" style="display: inline-block; margin-left: 5px; cursor: pointer;"></div> ${datum.quantity} (${datum.sku_count_etsy[datum.sku] !== undefined ? datum.sku_count_etsy[datum.sku] : 0})</div>` : 
							`<div style="display:flex; align-items:center; gap:10px;"><div class="view-on-etsy-inventory" style="display: inline-block; margin-left: 5px; cursor: pointer;"></div> ${datum.quantity} (0)</div>`}
						</td>
						<td>
							${datum.sku_count_woo !== undefined ? `<div style="display:flex; align-items:center; gap:10px;"><div class="view-on-woo-inventory" style="display: inline-block; margin-left: 5px; cursor: pointer;"></div> <span>${datum.quantity_woo} (${datum.sku_count_woo})</span></div>` : 'Not Linked'}
						</td>
                    </tr>
                `;
            });
            html = `
			<tr id="variation-drp-${listing_id}" class="etcpf_listing-variation-drp">
				<td colspan="${numberOfColumn}">
					<div class="scrollable-table-container">
						<table id="etcpf_listing-variation_drp_table-2"
							class="wp-list-table widefat fixed striped table-view-list products display nowrap" style="table-layout: auto;">
							<thead>
								<tr>
									<th>Attributes</th>
									<th>Stock</th>
									<th>SKU</th>
									<th>Etsy</th>
									<th>WooCommerce</th>
								</tr>
							</thead>
							<tbody>
							${variant_data_html}
							</tbody>
						</table>
					</div>
				</td>
			</tr>
            `;
			jQuery('#ajax-loader-cat-variation').hide();
        }
        window.etcpf_listing_variation_drp = listing_id;
        jQuery('#variation-drop-' + listing_id).parent().parent().after(html);
        jQuery('#etcpf_listing-variation_drp_table-2').DataTable({
            paging: false,
            searching: false,
            bInfo: false,
        });
    })
    return;
}

jQuery(document).on('click', '.view-on-etsy-inventory', function() {
    var sku = jQuery(this).closest('tr').find('td:contains("SKU")').text().replace('SKU: ', '');
	if (!sku) {
        // If the SKU is empty, check the second condition
        sku = jQuery(this).closest('tr').find('td.sku.column-sku').text().trim();
    }
    fetchProductDetails(sku,'etsy');
});
jQuery(document).on('click', '.view-on-woo-inventory', function() {
	jQuery('#ajax-loader-cat-woo').show();
    var sku = jQuery(this).closest('tr').find('td:contains("SKU:")').text().replace('SKU: ', '');
	if (!sku) {
        // If the SKU is empty, check the second condition
        sku = jQuery(this).closest('tr').find('td.sku.column-sku').text().trim();
    }
    fetchProductDetails(sku,'woo');
});

function fetchProductDetails(sku, service) {
    jQuery.ajax({
        url: ajaxurl, // Use the localized AJAX URL
        method: 'post',
        data: {
			action: 'exportfeed_etsy',
            sku: sku,
			service: service,
			feedpath: ETCPF.cmdpeekListingProducts,
			security: ETCPF.ETCPF_nonce,
        },
        success: function(response) {
            if (response.success) {
                displayProductDetails(response.data,sku,service);
            } else {
				jQuery('#ajax-loader-cat-woo').hide();
                alert('Failed to fetch product details.');
            }
        },
        error: function() {
			jQuery('#ajax-loader-cat-woo').hide();
            alert('Error occurred while fetching product details.');
        }
    });
}

function displayProductDetails(data, sku,service) {
    var modalBody = jQuery('#modalBody');
    modalBody.empty(); // Clear existing content

    var variant_data_html = '';

	if(service == 'etsy'){
		// Loop through each product object in the data array
		data.forEach(datum => {
			var etsyUrl = `https://www.etsy.com/your/shops/${datum.shop_name}/listing-editor/edit/${datum.listing_id}`;

			variant_data_html += `
				<tr>
					<td><strong>${datum.title}</strong></td>
					<td>${datum.sku}</td>
					<td>${datum.quantity}</td>
					<td><a href="${etsyUrl}" target="_blank">View on Etsy</a></td>
				</tr>
			`;
		});

		var html = `
			<div class="scrollable-table-container">
				<table id="etcpf_listing-variation_drp_table-3"
					class="wp-list-table widefat fixed striped table-view-list products display nowrap" style="table-layout: auto;">
					<thead>
						<tr>
							<th>Etsy Product</th>
							<th>SKU</th>
							<th>Stock</th>
							<th>View</th>
						</tr>
					</thead>
					<tbody>
						${variant_data_html}
					</tbody>
				</table>
			</div>
		`;
	} else {
		data.forEach(datum => {
			// Construct the edit link for each product
		
			// Generate the HTML for each product row
			variant_data_html += `
				<tr>
					<td><strong>${datum.title}</strong></td>
					<td>${datum.sku}</td>
					<td>${datum.quantity}</td>
					<td><a href="${datum.admin_url}" target="_blank">View on WooCommerce</a></td>
				</tr>
			`;
		});		

		var html = `
			<div class="scrollable-table-container">
				<table id="etcpf_listing-variation_drp_table-3"
					class="wp-list-table widefat fixed striped table-view-list products display nowrap" style="table-layout: auto;">
					<thead>
						<tr>
							<th>WooCommerce Product</th>
							<th>SKU</th>
							<th>Stock</th>
							<th>View</th>
						</tr>
					</thead>
					<tbody>
						${variant_data_html}
					</tbody>
				</table>
			</div>
		`;

	}
	modalBody.append(html);

	jQuery('#productModal').show();
	jQuery('#ajax-loader-cat-woo').hide();

}


// Onboarding process: goto 2nd form.
let etcpf_configure_etsy_shop_next = () => {
    jQuery('#etcpf_etsy-config-order-section').hide();
	jQuery('#etcpf_etsy-config-price-sync-section').fadeIn();
    jQuery('#etcpf_etsy-config-sync-section').hide();
	jQuery('#etcpf_etsy-import-section').hide();
    jQuery('#etcpf_etsy-connect-shop-section').hide();
    jQuery('.etcpf_stepper__nav--item.etcpf_item_fourth').addClass("current").siblings().removeClass('current');
    jQuery('.etcpf_stepper__nav--item.etcpf_item_third').addClass("visited").siblings().removeClass('visited');
    let selector = jQuery('div#etcpf_etsy-config-order-section');
	etcpf_config.woo_order_page_sync = jQuery(selector).find('#etcpf_woo_order_page_sync').prop('checked')
	? 'yes' : 'no';
    etcpf_config.sync_inventory = jQuery(selector).find('#etcpf_sync_inventory').prop('checked')
        ? 'yes' : 'no';
    etcpf_config.reduce_parent_inventory = jQuery(selector).find('#etcpf_sync_inventory_from_parent').prop('checked')
        ? 'yes' : 'no';
    etcpf_config.order_fetch_interval = jQuery(selector).find('#etcpf_order_fetch_interval').val()
        || 'thirty_min';

    window.etcpf_config = etcpf_config;
	try {
		jQuery.ajax({
			type: "post",
			url: ajaxurl,
			data: {
				data: window.etcpf_config || [],
				action: 'exportfeed_etsy',
				feedpath: ETCPF.cmdOnboardingSettingsUpdate,
				security: ETCPF.ETCPF_nonce
			},
			success: function (res) {
				console.log(res)
			}
		});
	} catch (e) {
		console.error(e);
		location.reload();
	}
	
	console.log(window.etcpf_config)
}
let etcpf_configure_etsy_shop_next_config = () => {
    let etcpf_config = {};

    jQuery('#etcpf_etsy-connect-shop-section').hide();
    jQuery('#etcpf_etsy-config-sync-section').fadeIn();
    jQuery('#etcpf_etsy-config-order-section').hide();
	jQuery('#etcpf_etsy-config-price-sync-section').hide();
	jQuery('#etcpf_etsy-import-section').hide();

    jQuery('.etcpf_stepper__nav--item.etcpf_item_second').addClass("current").siblings().removeClass('current');
    jQuery('.etcpf_stepper__nav--item.etcpf_item_first').addClass("visited").siblings().removeClass('visited');

    window.etcpf_config = etcpf_config;
}
// Onboarding process: go back to 1st form.
let etcpf_configure_etsy_shop_first = () => {
    jQuery('#etcpf_etsy-config-sync-section').hide();
    jQuery('#etcpf_etsy-config-order-section').hide();
	jQuery('#etcpf_etsy-import-section').hide();
	jQuery('#etcpf_etsy-config-price-sync-section').hide();
    jQuery('#etcpf_etsy-connect-shop-section').fadeIn();
    jQuery('.etcpf_stepper__nav--item.etcpf_item_first').removeClass('visited').siblings().removeClass('visited');
    jQuery('.etcpf_stepper__nav--item.etcpf_item_first').addClass("current").siblings().removeClass('current');
}

// Onboarding process: go back to 2nd form.
let etcpf_configure_etsy_shop_previous = () => {
    jQuery('#etcpf_etsy-connect-shop-section').hide();
	jQuery('#etcpf_etsy-import-section').hide();
	jQuery('#etcpf_etsy-config-price-sync-section').hide();
    jQuery('#etcpf_etsy-config-sync-section').fadeIn();
    jQuery('#etcpf_etsy-config-order-section').hide();
    jQuery('.etcpf_stepper__nav--item.etcpf_item_third').removeClass('current');
    jQuery('.etcpf_stepper__nav--item.etcpf_item_second').addClass("current").siblings().removeClass('current');
}

// Onboarding process: go to 3rd form,
// while fetching data stored from first form saved on window object.
let etcpf_configure_etsy_shop_final = () => {
	
    jQuery('#etcpf_etsy-config-sync-section').hide();
	jQuery('#etcpf_etsy-import-section').hide();
	jQuery('#etcpf_etsy-config-order-section').fadeIn();
    jQuery('#etcpf_etsy-connect-shop-section').hide();
	jQuery('#etcpf_etsy-config-price-sync-section').hide();
    jQuery('.etcpf_stepper__nav--item.etcpf_item_third').addClass("current").siblings().removeClass('current');
    jQuery('.etcpf_stepper__nav--item.etcpf_item_second').addClass("visited").siblings().removeClass('visited');;
    let selector = jQuery('div#etcpf_etsy-config-sync-section');

    etcpf_config = window.etcpf_config;

    etcpf_config.title_sync = jQuery(selector).find('#etcpf_sync_title').prop('checked')
        ? 'yes' : 'no';
    etcpf_config.description_sync = jQuery(selector).find('#etcpf_sync_description').prop('checked')
        ? 'yes' : 'no';
    etcpf_config.price_sync = jQuery(selector).find('#etcpf_sync_price').prop('checked')
        ? 'yes' : 'no';
    etcpf_config.tags_sync = jQuery(selector).find('#etcpf_sync_tags').prop('checked')
        ? 'yes' : 'no';
    etcpf_config.materials_sync = jQuery(selector).find('#etcpf_sync_materials').prop('checked')
        ? 'yes' : 'no';
    etcpf_config.images_sync = jQuery(selector).find('#etcpf_sync_images').prop('checked')
        ? 'yes' : 'no';
    /*  etcpf_config.wooImage_sync = jQuery(selector).find('#etcpf_sync_wooImage').prop('checked')
         ? 'yes' : 'no';
  */
    window.etcpf_config = etcpf_config;
	console.log(window.etcpf_config)
}
let etcpf_import_product = () => {
	let selector = jQuery('div#etcpf_etsy-config-price-sync-section');

	// Check if the section is visible.
	if (selector.css('display') !== 'none') {
		// Get the conversion rate value
		let conversionRate = jQuery(selector).find('#etcpf_default_conversion_rate_etsy').val().trim();
		let rate = parseFloat(conversionRate);

		// Check if the conversion rate is empty or invalid.
		if (isNaN(rate) || rate <= 0) {
			alert('Please enter a valid conversion rate.');
			jQuery('#etcpf_default_conversion_rate_etsy').focus();
			return; // Stop execution if the field is empty or invalid
		}
	}
	etcpf_config = window.etcpf_config;
	if (selector.css('display') !== 'none') {
		let conversionRate = jQuery(selector).find('#etcpf_default_conversion_rate_etsy').val().trim();
		console.log(conversionRate)
		if (conversionRate === '' || isNaN(conversionRate) || parseFloat(conversionRate) <= 0) {
			conversionRate = '1';
		}
		console.log(conversionRate)
		etcpf_config.default_conversion_rate = conversionRate;
	}
    jQuery('#etcpf_etsy-config-sync-section').hide();
    jQuery('#etcpf_etsy-connect-shop-section').hide();
    jQuery('#etcpf_etsy-config-order-section').hide();
	jQuery('#etcpf_etsy-config-price-sync-section').hide();
	jQuery('#etcpf_etsy-import-section').fadeIn();
	if (jQuery('.etcpf_stepper__nav--item.etcpf_item_fifth').length) {
		jQuery('.etcpf_stepper__nav--item.etcpf_item_fifth').addClass("current").siblings().removeClass('current');
		jQuery('.etcpf_stepper__nav--item.etcpf_item_fourth').addClass("visited").siblings().removeClass('visited');
	} else if (jQuery('.etcpf_stepper__nav--item.etcpf_item_fourth').length) {
		jQuery('.etcpf_stepper__nav--item.etcpf_item_fourth').addClass("current").siblings().removeClass('current');
		jQuery('.etcpf_stepper__nav--item.etcpf_item_third').addClass("visited").siblings().removeClass('visited');
	}
    window.etcpf_config = etcpf_config;
	console.log(window.etcpf_config)
	try {
		jQuery.ajax({
			type: "post",
			url: ajaxurl,
			data: {
				data: window.etcpf_config || [],
				action: 'exportfeed_etsy',
				feedpath: ETCPF.cmdOnboardingSettingsUpdate,
				security: ETCPF.ETCPF_nonce
			},
			success: function (res) {
				let shopLinkElement = jQuery('#etcpf_etsy-connect-shop-section').find('a[href*="https://www.etsy.com/shop/"]');
				let isShopConnected = shopLinkElement.length > 0;
				if (isShopConnected) {
					connection = 'true';
				} else {
					connection = 'false';
				}
				console.log(connection)
				if(connection === 'true'){
					etcpf_doReverseSync(connection, 'automatic')
					localStorage.removeItem('etcpf_connect_clicked');
				}
			}
		});
	} catch (e) {
		console.error(e);
		location.reload();
	}

	console.log(window.etcpf_config)
}

let etcpf_configure_etsy_shop_connect = () => {
    jQuery('#etcpf_configure_etsy_shop_connect_button').attr('disabled', true);
    jQuery('#etcpf_configure_etsy_shop_connect_button span').show();
    jQuery('.etcpf_stepper__nav--item a').removeAttr('disabled');
    try {
        etcpf_fetch_etsy_login_url();
		jQuery('.etcpf_stepper__nav--item.disabled').removeClass('disabled');
		localStorage.setItem('etcpf_connect_clicked', '1')
		// jQuery('.etcpf_stepper__nav--item a').attr('onclick', function() {
		// 	return jQuery(this).data('original-onclick');
		// });
    } catch (e) {
        console.error(e);
        location.reload();
    }
}

// Etsy Orders
jQuery(document).ready(function (e) {
    jQuery(document).on('click', '#etcpf_select_all_feed', function () {
        etcpf_check_all_feeds(this);
    })

    //run page wise task on load
    const queryString = window.location.search;
    const urlParams = new URLSearchParams(queryString);
    const page = urlParams.get('page');
    const tab = urlParams.get('tab');
    const search = urlParams.get('s');
	const filterByState = urlParams.get('filter-by-state');

    switch (page) {
        case 'etsy-export-feed-upload': //Uploaded Listing Page
			var search_box_html = '';
			if(urlParams.get('tab') === "uploaded_listings"){
				search_box_html = `
					<p style="float:left;">
						<label class="screen-reader-text" for="etcpf_uploaded_listing_page-search-input">search:</label>
						<input type="search" id="etcpf_uploaded_listing_page-search-input" name="s" value="${search || ''}" autocomplete="off">
						<input type="submit" id="search-submit" class="button" value="search">
					</p>
				`;
				jQuery('form#etcpf-uploaded-product-filter') > jQuery('div.tablenav.top').prepend(search_box_html);
			} else if(urlParams.get('tab') === "need_attention"){
				search_box_html = `
					<p style="float:left;">
						<label class="screen-reader-text" for="etcpf_uploaded_need_attention_page-search-input">search:</label>
						<input type="search" id="etcpf_uploaded_need_attention_page-search-input" name="s" value="${search || ''}" autocomplete="off">
						<input type="submit" id="search-submit" class="button" value="search">
					</p>
				`;
				filters_html = `
					<p style="float:left; margin-left: 10px; margin-top:0px;">
						<select id="filter-by-state" name="filter-by-state">
							<option value="">Filter By State</option>
							<option value="draft">Draft</option>
							<option value="active">Active</option>
							<option value="edit">Inactive</option>
						</select>
					</p>
				`;
				jQuery('form#etcpf-uploaded-product-filter-need-attention > div.tablenav.top').prepend(filters_html);
				jQuery('form#etcpf-uploaded-product-filter-need-attention') > jQuery('div.tablenav.top').prepend(search_box_html);
				if (filterByState) {
					jQuery('#filter-by-state').val(filterByState);
				}
				jQuery('#filter-by-state').on('change', function() {
					jQuery('form#etcpf-uploaded-product-filter-need-attention').submit();
				});
			} else if(urlParams.get('tab') === "synced_etsy"){
					search_box_html = `
					<p style="float:left;">
						<label class="screen-reader-text" for="etcpf_uploaded_synced_etsy_page-search-input">search:</label>
						<input type="search" id="etcpf_uploaded_synced_etsy_page-search-input" name="s" value="${search || ''}" autocomplete="off">
						<input type="submit" id="search-submit" class="button" value="search">
					</p>
				`;
				filters_html = `
					<p style="float:left; margin-left: 10px; margin-top:0px;">
						<select id="filter-by-state" name="filter-by-state">
							<option value="">Filter By State</option>
							<option value="draft">Draft</option>
							<option value="active">Active</option>
							<option value="edit">Inactive</option>
						</select>
					</p>
				`;
				jQuery('form#etcpf-uploaded-product-filter-synced-etsy > div.tablenav.top').prepend(filters_html);
				jQuery('form#etcpf-uploaded-product-filter-synced-etsy') > jQuery('div.tablenav.top').prepend(search_box_html);
				if (filterByState) {
					jQuery('#filter-by-state').val(filterByState);
				}
				jQuery('#filter-by-state').on('change', function() {
					jQuery('form#etcpf-uploaded-product-filter-synced-etsy').submit();
				});
			} else if(urlParams.get('tab') === "synced_sku"){
				search_box_html = `
					<p style="float:left;">
						<label class="screen-reader-text" for="etcpf_uploaded_synced_sku_etsy_page-search-input">search:</label>
						<input type="search" id="etcpf_uploaded_synced_sku_etsy_page-search-input" name="s" placeholder="search by sku.." value="${search || ''}" autocomplete="off">
						<input type="submit" id="search-submit" class="button" value="search">
					</p>
				`;
				filters_html = `
					<p style="float:left; margin-left: 10px; margin-top:0px;">
						<select id="filter-by-state" name="filter-by-state">
							<option value="">Filter By State</option>
							<option value="draft">Draft</option>
							<option value="active">Active</option>
							<option value="edit">Inactive</option>
						</select>
					</p>
				`;
				jQuery('form#etcpf-uploaded-product-filter-synced-sku-etsy > div.tablenav.top').prepend(filters_html);
				jQuery('form#etcpf-uploaded-product-filter-synced-sku-etsy') > jQuery('div.tablenav.top').prepend(search_box_html);
				if (filterByState) {
					jQuery('#filter-by-state').val(filterByState);
				}
				jQuery('#filter-by-state').on('change', function() {
					jQuery('form#etcpf-uploaded-product-filter-synced-sku-etsy').submit();
				});
			} else if(urlParams.get('tab') === "imported_etsy"){
				search_box_html = `
				<p style="float:left;">
					<label class="screen-reader-text" for="etcpf_uploaded_imported_etsy_page-search-input">search:</label>
					<input type="search" id="etcpf_uploaded_imported_etsy_page-search-input" name="s" value="${search || ''}" autocomplete="off">
					<input type="submit" id="search-submit" class="button" value="search">
				</p>
			`;
				filters_html = `
					<p style="float:left; margin-left: 10px; margin-top:0px;">
						<select id="filter-by-state" name="filter-by-state">
							<option value="">Filter By State</option>
							<option value="draft">Draft</option>
							<option value="active">Active</option>
							<option value="edit">Inactive</option>
						</select>
					</p>
				`;
				jQuery('form#etcpf-uploaded-product-filter-imported_etsy > div.tablenav.top').prepend(filters_html);
				jQuery('form#etcpf-uploaded-product-filter-imported_etsy') > jQuery('div.tablenav.top').prepend(search_box_html);
				if (filterByState) {
					jQuery('#filter-by-state').val(filterByState);
				}
				jQuery('#filter-by-state').on('change', function() {
					jQuery('form#etcpf-uploaded-product-filter-imported_etsy').submit();
				});
			} else if(urlParams.get('tab') === "imported_woo"){
				search_box_html = `
				<p style="float:left;">
					<label class="screen-reader-text" for="etcpf_uploaded_imported_woo_page-search-input">search:</label>
					<input type="search" id="etcpf_uploaded_imported_etsy_page-search-input" name="s" value="${search || ''}" autocomplete="off">
					<input type="submit" id="search-submit" class="button" value="search">
				</p>
			`;
				jQuery('form#etcpf-uploaded-product-filter-imported_woo') > jQuery('div.tablenav.top').prepend(search_box_html);
			} else if(urlParams.get('tab') === "not_linked"){
				search_box_html = `
				<p style="float:left;">
					<label class="screen-reader-text" for="etcpf_uploaded_not-linked-woo_page-search-input">search:</label>
					<input type="search" id="etcpf_uploaded_imported_etsy_page-search-input" name="s" value="${search || ''}" autocomplete="off">
					<input type="submit" id="search-submit" class="button" value="search">
				</p>
			`;
				jQuery('form#etcpf-uploaded-product-filter-not-linked-woo') > jQuery('div.tablenav.top').prepend(search_box_html);
			}  else {
				search_box_html = `
					<p style="float:left;">
						<label class="screen-reader-text" for="etcpf_uploaded_listing_page-search-input">search:</label>
						<input type="search" id="etcpf_uploaded_listing_page-search-input" name="s" value="${search || ''}" autocomplete="off">
						<input type="submit" id="search-submit" class="button" value="search">
					</p>
				`;
				filters_html = `
					<p style="float:left; margin-left: 10px; margin-top:0px;">
						<select id="filter-by-state" name="filter-by-state">
							<option value="">Filter By State</option>
							<option value="draft">Draft</option>
							<option value="active">Active</option>
							<option value="edit">Inactive</option>
						</select>
					</p>
				`;
				jQuery('form#etcpf-uploaded-product-filter-imported_etsy > div.tablenav.top').prepend(filters_html);
				jQuery('form#etcpf-uploaded-product-filter-imported_etsy') > jQuery('div.tablenav.top').prepend(search_box_html);
				if (filterByState) {
					jQuery('#filter-by-state').val(filterByState);
				}
				jQuery('#filter-by-state').on('change', function() {
					jQuery('form#etcpf-uploaded-product-filter-imported_etsy').submit();
				});
			}
            break;

        case 'etsy-export-feed-shipping': //shipping template page
            const fetch = urlParams.get('fetch');
            let shipping_configuration_page = urlParams.get('page');
			let tabs = urlParams.get('tab');

            if (fetch == 'true') {
                etcpf_updateShippingTemplate();
            }

            // if( shipping_configuration_page == "etsy-export-feed-shipping") {
                // var make_default = jQuery('#default_etsy_shipping:checked').val();
                // if (!make_default) {
                //     localStorage.setItem("etcpf_shipping_default_alert", true);
                // } else {
                //     localStorage.setItem("etcpf_shipping_default_alert", false);
                // }
				// if (jQuery('#etcpf_shipping_template_table tbody tr td').text().includes("No fixed shipping templates found. Please refresh shipping templates")) {
				// 	localStorage.setItem("etcpf_shipping_default_alert", false);
				// }
            // }

            if( localStorage.getItem('is_refreshed') === null ){
                jQuery(document).ready(function(e){
                    etcpf_updateShippingTemplate();
                    localStorage.setItem('is_refreshed', 1);
                });
            } else {
                localStorage.removeItem('is_refreshed');
            }

            jQuery(document).off("click", ".etcpf_refresh_shipping_button").on("click", ".etcpf_refresh_shipping_button", function (e) {
                etcpf_updateShippingTemplate();
                localStorage.setItem('is_refreshed', 1);
            });

			// if( tabs == "settings") {
			// 	jQuery(document).ready(function () {
			// 		if ( localStorage.getItem("etcpf_shipping_default_alert" ) == 'true') {
			// 			alert( 'Please select a default shipping template from the table below.' );
			// 			localStorage.setItem("etcpf_shipping_default_alert", false);
			// 		}
			// 	});
            // }
            break;
		
		case 'etsy-export-feed-return-policy':
			if (localStorage.getItem('is_policy_refreshed') === null) {
				jQuery(document).ready(function () {
					jQuery(".etcpf_fetch_return_policy").trigger("click");
					localStorage.setItem('is_policy_refreshed', 1);
				});
			} else {
				localStorage.removeItem('is_policy_refreshed');
			}

			// Attach click event handler after the initial trigger
			jQuery(document).off("click", ".etcpf_fetch_return_policy").on("click", ".etcpf_fetch_return_policy", function (e) {
				etcpf_fetchReturnPoliciesFromEtsy();
				localStorage.setItem('is_policy_refreshed', 1);
			});
			break;

        case 'etsy-export-feed-order':
            let etsy_export_feed_order_debug = urlParams.get('debug');
            if (etsy_export_feed_order_debug == 'true') {
                jQuery('.metabox-holder.columns-2#post-body').show();
            }
            break;

        case 'etsy-export-feed-configure': // Etsy shop authorization flow
            let stage = urlParams.get('stage');
            let oauth_token = urlParams.get('oauth_token');
            let refresh_token = urlParams.get('refresh_token');
			let loader = jQuery('#ajax-loader-cat-import-onboard');

            if ('2' == stage && oauth_token && refresh_token) {
				loader.show()
				etcpf_authorize();
				localStorage.setItem('triggerClickAfterRedirect', 'true');
            }
            break;


        default:
        //do nothing
    }
});

// for wordpress database upgrade
jQuery(document).on('click', '#etcpf_update_plugin_database', function () {
    let button = jQuery(this);
    button.html("Updating it.. ");
    button.attr('disabled', true)
    jQuery.ajax({
        url: ajaxurl,
        type: 'post',
        dataType: 'json',
        data: {
            action: 'exportfeed_etsy',
            feedpath: 'database/full_upgrade.php',
            security: ETCPF.ETCPF_nonce,
        },
        success: function (r) {
            location.reload();
        },
        error: function (e) {
            alert('Something went wrong while updating etsy plugin database.Please try it later on');
            location.reload();
        }
    })
});

jQuery(document).ready( function () {
    jQuery('#etcpf-upgrade-account-popup-modal .close').click(function() {
        jQuery('#etcpf-upgrade-account-popup-modal').hide();
    })

    jQuery(window).click(function(event) {
        if (event.target === jQuery('#etcpf-upgrade-account-popup-modal')[0]) {
            jQuery('#etcpf-upgrade-account-popup-modal').hide();
        }
    })
	jQuery('#productModal .close').click(function() {
        jQuery('#productModal').hide();
    })

    jQuery(window).click(function(event) {
        if (event.target === jQuery('#productModal')[0]) {
            jQuery('#productModal').hide();
        }
    })
})

jQuery(document).ready(function($) {
    if (jQuery('#etsy-feed-resubmit').val() === '1') {
        // Trigger the click event of the button using the class selector
        jQuery(".start-upload-button").trigger("click");
    }
});