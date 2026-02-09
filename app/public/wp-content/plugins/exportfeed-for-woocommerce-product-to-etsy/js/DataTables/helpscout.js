jQuery(document).ready(function ($) {
	function loadBeacon() {
		var scriptTag = document.getElementsByTagName("script")[0];
		var beaconScript = document.createElement("script");
		beaconScript.type = "text/javascript";
		beaconScript.async = true;
		beaconScript.src = "https://beacon-v2.helpscout.net";
		beaconScript.onload = function () {
			window.Beacon('init', 'ad061480-775a-4d47-bc98-6a04df5bbd17');

			// Check if helpscout object exists and has the necessary properties.
			if (typeof ETCPF !== 'undefined' && ETCPFhelpscout && ETCPFhelpscout.userInfo) {
				window.Beacon('identify', {
					name: ETCPFhelpscout.userInfo.name,
					email: ETCPFhelpscout.userInfo.email,
				});
			}
		};
		scriptTag.parentNode.insertBefore(beaconScript, scriptTag);
	}

	if (window.Beacon === undefined) {
		window.Beacon = function (method, options, data) {
			window.Beacon.readyQueue.push({ method: method, options: options, data: data });
		};
		window.Beacon.readyQueue = [];
	}

	if (document.readyState === "complete") {
		loadBeacon();
	} else if (window.attachEvent) {
		window.attachEvent("onload", loadBeacon);
	} else {
		window.addEventListener("load", loadBeacon, false);
	}
});