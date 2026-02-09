let variationAttributes;
jQuery(document).ready(function () {
  jQuery(document).on('click', '.notice-dismiss', function () {
    jQuery(this).parent().hide();
  });

  jQuery(".toggle-more-options").click(function () {
    jQuery(this).text(jQuery(this).text() == 'Show More' ? 'Hide' : 'Show More');
    jQuery("#uploaded-table").toggle();
  });

  jQuery(".error-img").click(function () {
    var attrid = this.id;
    var id = attrid.replace("error_image_", '');
    id = parseInt(id);
  });

  jQuery(document).on('click', '#property-value-etsy', function (event) {
    jQuery(".property-value-etsy_spinner").show();
    let payload = {
      action: 'exportfeed_etsy',
      feedpath: ETCPF.cmdUpdateOption,
      security: ETCPF.ETCPF_nonce,
      perform: 'fetch_etsy_orders',
      optionkey: jQuery('#property-value-etsy-input').attr('name'),
      propertykey: jQuery('#property-value-etsy-input').val()
    };

    etcpf_globalAjax('property-value-etsy-input', payload, function (err, data) {
      jQuery(".property-value-etsy_spinner").hide();
      if (data === false) {
        console.log(data.message);
      }
    })
  });

  jQuery(document).on('change', '#variation-upload-type', function (event) {
    event.preventDefault();
    if (jQuery(this).val() === '0') {
      jQuery('.profile-variartion-notice').html("Please Select Appropriate variation Profile");
      return false;
    }
    etcpf_submit_this_form();
  });

  jQuery(document).on('change', "[name='choose']", function (event) {
    let noprofileSelector = jQuery('#no-profile-message');
    if (jQuery(this).val() === 'single') {
      jQuery('.draggable_section.variation-upload-div').show();
      jQuery('#property-value-etsy-input').parent().hide();
      if (noprofileSelector.text()) {
        noprofileSelector.show();
        jQuery('#showspin').hide();
      }
    } else {
      jQuery('.draggable_section.variation-upload-div').hide();
      jQuery('#property-value-etsy-input').parent().show();
      if (noprofileSelector.text()) {
        noprofileSelector.hide();
        jQuery('#showspin').show();
      }
    }
    etcpf_submit_this_form();
  });

  let etcpf_submit_this_form = function () {
    let payload = {
      action: 'exportfeed_etsy',
      feedpath: ETCPF.cmdsinglevariationpreparation,
      security: ETCPF.ETCPF_nonce,
      data: jQuery("form").serialize(),
      perform: 'updateProfile',
    };
    etcpf_globalAjax(this, payload, function (error, data) {
      if (error) {
        console.log(error);
      } else {
		var test = jQuery("#feed-error-display");
		console.log(test);
        if (data.variation_type === 'single') {
		  if(jQuery("#feed-error-display") == "Please select variation profile to proceed"){
			jQuery("#feed-error-display").html("");
		  }
          jQuery(".profile-variartion-notice").css({'display': 'inline-block'});
          jQuery(".profile-variartion-notice").html(
            "This variation profile contains following variation attributes.<br> Variation Order: [" + data.variation_data + "] <br>" +
            "Value Format:<br>" + "<b>" + data.variation_result + "</b><br>" +
            " Variation attributes of products that are not included in variation profiles will also be uploaded to etsy <a target='_blank' href='" + window.origin + "/wp-admin/admin.php?page=etsy-export-feed-setting&task=profiling&action=edit&id=" + data.id + "'>View Detail</a>"
          );
        }
        if (jQuery('#showspin').html() === 'Finished') {
          jQuery('#ajax-loader-cat-import').show();
          location.reload();
        }
      }
    });
  }
});