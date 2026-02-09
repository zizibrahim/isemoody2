<div class="etcpf-upload-block">
    <form id="regForm" action="#">
        <header>
            <h1> Upload Product Listings</h1>
        </header>
        <section class="etcpf-upload-body">
		<div class="etcpf-feed-details">
			<div class="tab details-feed">Feed Name:</span> hoodies-iii</div>
			<div class="tab details-feed">Feed Path:</span> <a href="http://local.exportfeed.com/wp-content/uploads/etsy_merchant_feeds/Etsy/hoodies-iii.xml" target="_blank">http://local.exportfeed.com/wp-content/uploads/etsy_merchant_feeds/Etsy/hoodies-iii.xml</a></div>
			<div class="tab details-feed">Total Products with Variation:</span> 127</div>
			<div class="tab note">Note: Please click "Show More" to see the upload process in detail.</div>
		</div>


        </section>
        <div class="etcpf-footer-action">
            <span>Products that will be uploaded</span>
            <button class="button-primary" type="button" id="etcpfUploadBtn" onclick="return etcpf_runJsCronForUpload( 3 );">Start Uploading
            </button>
            <div class="spinner"></div>
        </div>
        <div class="etcpf-products-table">
            <table class="striped widefat" id="uploaded-table">
                <thead>
                <tr>
                    <th>Products</th>
                    <th>Listing ID</th>
                    <th>Upload Result</th>
                    <th>Variation Result</th>
                    <th>Status</th>
                </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
        <input type="hidden" id="etsy-feed-resubmit" name="resubmit-feed" value="0">

        <input type="hidden" id="etsy-feed-uploadfailed" name="uploadfailed-feed" value="0">
    </form>
</div>