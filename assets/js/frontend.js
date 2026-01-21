/**
 * Frontend JavaScript
 * Version: 1.0.0
 */

(function ($) {
	"use strict";

	let map = null;
	let markers = [];
	let markerClusterGroup = null;

	$(document).ready(function () {
		if ($(".ess-store-locator").length) {
			initStoreLocator();
		}
	});

	/**
	 * Initialize store locator
	 */
	function initStoreLocator() {
		const $container = $(".ess-store-locator");
		const $provinceFilter = $("#ess-province-filter");
		const $wardFilter = $("#ess-ward-filter");

		// Initialize map
		initMap();

		// Restore saved selections or use first province
		initializeFilters();

		// Province change handler
		$provinceFilter.on("change", function () {
			const provinceId = $(this).val();

			// Save to localStorage
			if (provinceId) {
				localStorage.setItem("ess_frontend_province", provinceId);
				loadWards(provinceId, function () {
					// Auto load stores after wards loaded
					loadStores();
				});
			} else {
				localStorage.removeItem("ess_frontend_province");
				localStorage.removeItem("ess_frontend_ward");
				$wardFilter
					.html('<option value="">-- Chọn Xã/Phường --</option>')
					.prop("disabled", true);
				clearMap();
				clearStoreList();
			}
		});

		// Ward change handler
		$wardFilter.on("change", function () {
			const wardId = $(this).val();

			// Save to localStorage
			if (wardId) {
				localStorage.setItem("ess_frontend_ward", wardId);
			} else {
				localStorage.removeItem("ess_frontend_ward");
			}

			// Auto load stores
			loadStores();
		});

		// View on map button
		$(document).on("click", ".ess-view-on-map", function () {
			const $item = $(this).closest(".ess-store-item");
			const lat = parseFloat($item.data("lat"));
			const lng = parseFloat($item.data("lng"));

			if (lat && lng) {
				// Highlight item
				$(".ess-store-item").removeClass("active");
				$item.addClass("active");

				// Focus map
				map.setView([lat, lng], 16);

				// Find and open marker popup
				markers.forEach(function (marker) {
					const markerLatLng = marker.getLatLng();
					if (markerLatLng.lat === lat && markerLatLng.lng === lng) {
						marker.openPopup();
					}
				});

				// Scroll to map on mobile
				if (window.innerWidth <= 992) {
					$("html, body").animate(
						{
							scrollTop: $(".ess-map-section").offset().top - 20,
						},
						500,
					);
				}
			}
		});
	}

	/**
	 * Initialize filters with saved values or first province
	 */
	function initializeFilters() {
		const $provinceFilter = $("#ess-province-filter");
		const $wardFilter = $("#ess-ward-filter");

		// Check if there's a saved province in localStorage
		const savedProvinceId = localStorage.getItem("ess_frontend_province");
		const savedWardId = localStorage.getItem("ess_frontend_ward");

		let provinceToLoad = null;

		if (
			savedProvinceId &&
			$provinceFilter.find(`option[value="${savedProvinceId}"]`).length
		) {
			// Use saved province if exists
			provinceToLoad = savedProvinceId;
		} else {
			// Use first province in the list
			const $firstProvince = $provinceFilter
				.find("option:not([value=''])")
				.first();
			if ($firstProvince.length) {
				provinceToLoad = $firstProvince.val();
			}
		}

		if (provinceToLoad) {
			// Set province value
			$provinceFilter.val(provinceToLoad);

			// Load wards for this province
			loadWards(provinceToLoad, function () {
				// After wards loaded, restore ward selection if exists
				if (
					savedWardId &&
					$wardFilter.find(`option[value="${savedWardId}"]`).length
				) {
					$wardFilter.val(savedWardId);
				}

				// Load stores automatically
				loadStores();
			});
		}
	}

	/**
	 * Initialize map
	 */
	function initMap() {
		const centerLat = essFrontend.mapCenterLat;
		const centerLng = essFrontend.mapCenterLng;
		const zoom = essFrontend.mapZoom;

		map = L.map("ess-map").setView([centerLat, centerLng], zoom);

		L.tileLayer(essFrontend.mapTileUrl, {
			attribution: essFrontend.mapAttribution,
			maxZoom: 19,
		}).addTo(map);

		// Initialize marker cluster group if enabled
		if (
			essFrontend.enableClustering == 1 &&
			typeof L.markerClusterGroup !== "undefined"
		) {
			markerClusterGroup = L.markerClusterGroup({
				spiderfyOnMaxZoom: true,
				showCoverageOnHover: false,
				zoomToBoundsOnClick: true,
			});
			map.addLayer(markerClusterGroup);
		}
	}

	/**
	 * Get wards cache key
	 */
	function getWardsCacheKey(provinceId) {
		return `ess_wards_${provinceId}`;
	}

	/**
	 * Get wards from cache
	 */
	function getWardsFromCache(provinceId) {
		const cacheKey = getWardsCacheKey(provinceId);
		const cached = localStorage.getItem(cacheKey);

		if (!cached) {
			return null;
		}

		try {
			const data = JSON.parse(cached);
			const now = new Date().getTime();
			const cacheTime = data.timestamp || 0;
			const cacheAge = now - cacheTime;
			const maxAge = 30 * 60 * 1000; // 30 phút

			// Kiểm tra cache còn hiệu lực
			if (cacheAge < maxAge) {
				return data.wards;
			}

			// Cache hết hạn, xóa đi
			localStorage.removeItem(cacheKey);
		} catch (e) {
			// Cache không hợp lệ, xóa đi
			localStorage.removeItem(cacheKey);
		}

		return null;
	}

	/**
	 * Save wards to cache
	 */
	function saveWardsToCache(provinceId, wards) {
		const cacheKey = getWardsCacheKey(provinceId);
		const data = {
			timestamp: new Date().getTime(),
			wards: wards,
		};

		try {
			localStorage.setItem(cacheKey, JSON.stringify(data));
		} catch (e) {
			// localStorage đầy hoặc bị lỗi, bỏ qua
			console.warn("Không thể lưu cache wards:", e);
		}
	}

	/**
	 * Load wards by province
	 */
	function loadWards(provinceId, callback) {
		const $wardFilter = $("#ess-ward-filter");

		// Kiểm tra cache trước
		const cachedWards = getWardsFromCache(provinceId);
		if (cachedWards) {
			// Dùng data từ cache
			let options = '<option value="">-- Tất cả Xã/Phường --</option>';
			cachedWards.forEach(function (ward) {
				if (ward.status == 1) {
					options += `<option value="${ward.id}">${ward.name}</option>`;
				}
			});
			$wardFilter.html(options).prop("disabled", false);

			// Call callback if provided
			if (typeof callback === "function") {
				callback();
			}
			return;
		}

		// Không có cache, gọi AJAX
		$.ajax({
			url: essFrontend.ajaxUrl,
			type: "GET",
			data: {
				action: "ess_get_wards",
				province_id: provinceId,
			},
			beforeSend: function () {
				$wardFilter
					.html('<option value="">Đang tải...</option>')
					.prop("disabled", true);
			},
			success: function (response) {
				if (response.success && response.data) {
					const wards = response.data;

					// Lưu vào cache
					saveWardsToCache(provinceId, wards);

					// Hiển thị
					let options = '<option value="">-- Tất cả Xã/Phường --</option>';
					wards.forEach(function (ward) {
						if (ward.status == 1) {
							options += `<option value="${ward.id}">${ward.name}</option>`;
						}
					});
					$wardFilter.html(options).prop("disabled", false);

					// Call callback if provided
					if (typeof callback === "function") {
						callback();
					}
				}
			},
			error: function () {
				$wardFilter.html('<option value="">Lỗi tải dữ liệu</option>');
			},
		});
	}

	/**
	 * Get cache key for stores
	 */
	function getStoresCacheKey(provinceId, wardId) {
		return `ess_stores_${provinceId}_${wardId || "all"}`;
	}

	/**
	 * Get stores from cache
	 */
	function getStoresFromCache(provinceId, wardId) {
		const cacheKey = getStoresCacheKey(provinceId, wardId);
		const cached = localStorage.getItem(cacheKey);

		if (!cached) {
			return null;
		}

		try {
			const data = JSON.parse(cached);
			const now = new Date().getTime();
			const cacheTime = data.timestamp || 0;
			const cacheAge = now - cacheTime;
			const maxAge = 30 * 60 * 1000; // 30 phút

			// Kiểm tra cache còn hiệu lực
			if (cacheAge < maxAge) {
				return data.stores;
			}

			// Cache hết hạn, xóa đi
			localStorage.removeItem(cacheKey);
		} catch (e) {
			// Cache không hợp lệ, xóa đi
			localStorage.removeItem(cacheKey);
		}

		return null;
	}

	/**
	 * Save stores to cache
	 */
	function saveStoresToCache(provinceId, wardId, stores) {
		const cacheKey = getStoresCacheKey(provinceId, wardId);
		const data = {
			timestamp: new Date().getTime(),
			stores: stores,
		};

		try {
			localStorage.setItem(cacheKey, JSON.stringify(data));
		} catch (e) {
			// localStorage đầy hoặc bị lỗi, bỏ qua
			console.warn("Không thể lưu cache:", e);
		}
	}

	/**
	 * Load stores
	 */
	function loadStores() {
		const provinceId = $("#ess-province-filter").val();
		const wardId = $("#ess-ward-filter").val();

		if (!provinceId) {
			alert("Vui lòng chọn Tỉnh/Thành phố");
			return;
		}

		const $loading = $("#ess-loading");
		const $storeItems = $("#ess-store-items");

		// Kiểm tra cache trước
		const cachedStores = getStoresFromCache(provinceId, wardId);
		if (cachedStores) {
			// Dùng data từ cache
			updateStoreList(cachedStores);
			updateMap(cachedStores);
			$(".ess-store-count").text(`(${cachedStores.length})`);
			return;
		}

		// Không có cache hoặc cache hết hạn, gọi AJAX
		$.ajax({
			url: essFrontend.ajaxUrl,
			type: "GET",
			data: {
				action: "ess_get_stores",
				province_id: provinceId,
				ward_id: wardId || "",
			},
			beforeSend: function () {
				$loading.show();
				$storeItems.hide();
			},
			success: function (response) {
				if (response.success && response.data) {
					const stores = response.data;

					// Lưu vào cache
					saveStoresToCache(provinceId, wardId, stores);

					// Hiển thị
					updateStoreList(stores);
					updateMap(stores);

					// Update count
					$(".ess-store-count").text(`(${stores.length})`);
				}
			},
			error: function () {
				alert("Có lỗi xảy ra khi tải dữ liệu");
			},
			complete: function () {
				$loading.hide();
				$storeItems.show();
			},
		});
	}

	/**
	 * Update store list
	 */
	function updateStoreList(stores) {
		const $storeItems = $("#ess-store-items");

		if (!stores || stores.length === 0) {
			$storeItems.html(
				'<div class="ess-no-stores"><p>Không tìm thấy cửa hàng nào.</p></div>',
			);
			return;
		}

		let html = "";
		stores.forEach(function (store) {
			html += `
                <div class="ess-store-item" data-id="${store.id}" data-lat="${store.lat}" data-lng="${store.lng}">
                    <div class="ess-store-item-header">
                        <h5>${escapeHtml(store.store_name)}</h5>
                    </div>
                    <div class="ess-store-item-body">
                        ${
													store.address
														? `
                            <p class="ess-store-address">
                                <span>${escapeHtml(store.address)}${store.ward_name ? ", " + escapeHtml(store.ward_name) : ""}${store.province_name ? ", " + escapeHtml(store.province_name) : ""}</span>
                            </p>
                        `
														: ""
												}
                        ${
													store.phone
														? `
                            <p class="ess-store-phone">
                                <a href="tel:${escapeHtml(store.phone)}">Điện thoại: ${escapeHtml(store.phone)}</a>
                            </p>
                        `
														: ""
												}
                        ${
													store.open_time
														? `
                            <p class="ess-store-time">
                                <span>Giờ mở cửa: ${escapeHtml(store.open_time)}</span>
                            </p>
                        `
														: ""
												}
                    </div>
                    <div class="ess-store-item-footer">
                        <button type="button" class="ess-btn ess-btn-sm ess-view-on-map" data-store-id="${store.id}">
                            Xem trên bản đồ
                        </button>
                    </div>
                </div>
            `;
		});

		$storeItems.html(html);
	}

	/**
	 * Update map with markers
	 */
	function updateMap(stores) {
		// Clear existing markers
		clearMap();

		if (!stores || stores.length === 0) {
			return;
		}

		const bounds = [];

		stores.forEach(function (store) {
			if (store.lat && store.lng) {
				const lat = parseFloat(store.lat);
				const lng = parseFloat(store.lng);

				// Create popup content
				const popupContent = createPopupContent(store);

				// Create marker
				const marker = L.marker([lat, lng]).bindPopup(popupContent);

				markers.push(marker);
				bounds.push([lat, lng]);

				// Add to cluster or map
				if (markerClusterGroup) {
					markerClusterGroup.addLayer(marker);
				} else {
					marker.addTo(map);
				}
			}
		});

		// Fit bounds if we have markers
		if (bounds.length > 0) {
			map.fitBounds(bounds, {
				padding: [50, 50],
				maxZoom: 15,
			});
		}
	}

	/**
	 * Create popup content for marker
	 */
	function createPopupContent(store) {
		let content = '<div class="ess-popup">';

		// Header
		content += '<div class="ess-popup-header">';
		content += `<h5>${escapeHtml(store.store_name)}</h5>`;
		content += "</div>";

		// Body
		content += '<div class="ess-popup-body">';

		if (store.address) {
			content += `
                <p class="ess-store-address">
                    <span>${escapeHtml(store.address)}${store.ward_name ? ", " + escapeHtml(store.ward_name) : ""}${store.province_name ? ", " + escapeHtml(store.province_name) : ""}</span>
                </p>
            `;
		}

		if (store.phone) {
			content += `
                <p class="ess-store-phone">
                    <a href="tel:${escapeHtml(store.phone)}">Điện thoại: ${escapeHtml(store.phone)}</a>
                </p>
            `;
		}

		if (store.email) {
			content += `
                <p class="ess-store-email">
                    <a href="mailto:${escapeHtml(store.email)}">Email: ${escapeHtml(store.email)}</a>
                </p>
            `;
		}

		if (store.open_time) {
			content += `
                <p class="ess-store-time">
                    <span>Giờ mở cửa: ${escapeHtml(store.open_time)}</span>
                </p>
            `;
		}

		content += "</div>";

		// Footer with directions link
		if (store.lat && store.lng) {
			const googleMapsUrl = `https://www.google.com/maps/dir/?api=1&destination=${store.lat},${store.lng}`;
			// const googleMapsUrl = `https://www.google.com/maps?q=${store.lat},${store.lng}`;
			content += '<div class="ess-popup-footer">';
			content += `<a href="${googleMapsUrl}" target="_blank" rel="noopener" class="ess-btn">Chỉ đường</a>`;
			content += "</div>";
		}

		content += "</div>";

		return content;
	}

	/**
	 * Clear map markers
	 */
	function clearMap() {
		if (markerClusterGroup) {
			markerClusterGroup.clearLayers();
		} else {
			markers.forEach(function (marker) {
				map.removeLayer(marker);
			});
		}
		markers = [];
	}

	/**
	 * Clear store list
	 */
	function clearStoreList() {
		$("#ess-store-items").html(
			'<div class="ess-no-stores"><p>Vui lòng chọn tỉnh/thành phố để tìm kiếm cửa hàng.</p></div>',
		);
		$(".ess-store-count").text("(0)");
	}

	/**
	 * Escape HTML
	 */
	function escapeHtml(text) {
		if (!text) return "";
		const map = {
			"&": "&amp;",
			"<": "&lt;",
			">": "&gt;",
			'"': "&quot;",
			"'": "&#039;",
		};
		return text.toString().replace(/[&<>"']/g, function (m) {
			return map[m];
		});
	}
})(jQuery);
