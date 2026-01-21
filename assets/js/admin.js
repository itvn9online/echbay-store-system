/**
 * Admin JavaScript
 */

(function ($) {
	"use strict";

	let map = null;
	let marker = null;

	$(document).ready(function () {
		// Init map picker if exists
		if ($("#ess-map-picker").length) {
			initMapPicker();
		}

		// Restore saved selections from localStorage
		restoreSelections();

		// Province change handler - load wards
		$(".ess-province-select").on("change", function () {
			const provinceId = $(this).val();
			const $wardSelect = $(".ess-ward-select");

			// Save to localStorage
			if (provinceId) {
				localStorage.setItem("ess_selected_province", provinceId);
			} else {
				localStorage.removeItem("ess_selected_province");
				localStorage.removeItem("ess_selected_ward");
			}

			if (!provinceId) {
				$wardSelect
					.html('<option value="">-- Chọn Xã/Phường --</option>')
					.prop("disabled", true);
				return;
			}

			// Load wards via AJAX
			loadWards(provinceId, $wardSelect);

			// Move map to province location if map exists and province has coordinates
			if (map) {
				const $selectedOption = $(this).find("option:selected");
				const lat = $selectedOption.data("lat");
				const lng = $selectedOption.data("lng");

				if (lat && lng) {
					map.setView([parseFloat(lat), parseFloat(lng)], 10, {
						animate: true,
						duration: 0.5,
					});
				}
			}
		});

		// Ward change handler - save to localStorage
		$(".ess-ward-select").on("change", function () {
			const wardId = $(this).val();
			if (wardId) {
				localStorage.setItem("ess_selected_ward", wardId);
			} else {
				localStorage.removeItem("ess_selected_ward");
			}

			// Move map to ward location if map exists and ward has coordinates
			if (map && wardId) {
				const $selectedOption = $(this).find("option:selected");
				const lat = $selectedOption.data("lat");
				const lng = $selectedOption.data("lng");

				if (lat && lng) {
					map.setView([parseFloat(lat), parseFloat(lng)], 13, {
						animate: true,
						duration: 0.5,
					});
				} else {
					// Fall back to province coordinates if ward doesn't have coordinates
					const provinceLat = $selectedOption.data("province-lat");
					const provinceLng = $selectedOption.data("province-lng");

					if (provinceLat && provinceLng) {
						map.setView(
							[parseFloat(provinceLat), parseFloat(provinceLng)],
							12,
							{
								animate: true,
								duration: 0.5,
							},
						);
					}
				}
			}
		});

		// Find coordinates button handler
		$("#ess-find-coords").on("click", function () {
			const $button = $(this);
			let locationName = $("#name").val();

			if (!locationName) {
				alert("Vui lòng nhập tên Tỉnh/Thành phố hoặc Xã/Phường trước");
				return;
			}

			// If we're on ward page, append province name for better accuracy
			const $provinceSelect = $("#province_id");
			if ($provinceSelect.length && $provinceSelect.val() != "") {
				const provinceName = $provinceSelect.find("option:selected").text();
				if (provinceName && provinceName !== "-- Chọn Tỉnh/Thành phố --") {
					locationName = locationName + ", " + provinceName;
				}
			}
			console.log("Searching coordinates for:", locationName);

			// Disable button during search
			$button.prop("disabled", true).text("Đang tìm...");

			// Call Nominatim API
			$.ajax({
				url: "https://nominatim.openstreetmap.org/search",
				type: "GET",
				data: {
					q: locationName + ", Vietnam",
					format: "json",
					limit: 1,
				},
				success: function (results) {
					if (results && results.length > 0) {
						const lat = parseFloat(results[0].lat);
						const lng = parseFloat(results[0].lon);

						// Update coordinate inputs
						updateCoordinates(lat, lng);

						// Update map and marker
						if (map) {
							map.setView([lat, lng], 15, {
								animate: true,
								duration: 0.5,
							});

							if (marker) {
								marker.setLatLng([lat, lng]);
							} else {
								marker = L.marker([lat, lng], {
									draggable: true,
								}).addTo(map);

								marker.on("dragend", function () {
									const position = marker.getLatLng();
									updateCoordinates(position.lat, position.lng);
								});
							}
						}

						console.log(
							"Đã tìm thấy tọa độ! Bạn có thể điều chỉnh lại trên bản đồ nếu cần.",
						);
					} else {
						alert(
							"Không tìm thấy tọa độ cho địa điểm này. Vui lòng thử lại với tên chính xác hơn.",
						);
					}
				},
				error: function () {
					alert("Lỗi khi gọi API geocoding. Vui lòng thử lại sau.");
				},
				complete: function () {
					// Re-enable button
					$button
						.prop("disabled", false)
						.html(
							'<span class="dashicons dashicons-search"></span> Tìm tọa độ',
						);
				},
			});
		});

		// Find coordinates from ward button handler (for stores page)
		$("#ess-find-coords-from-ward").on("click", function () {
			const $button = $(this);
			const $wardSelect = $("#ward_id");
			const wardId = $wardSelect.val();

			if (!wardId) {
				alert("Vui lòng chọn Xã/Phường trước");
				return;
			}

			const $selectedOption = $wardSelect.find("option:selected");
			const lat = $selectedOption.data("lat");
			const lng = $selectedOption.data("lng");

			if (lat && lng) {
				// Update coordinate inputs
				updateCoordinates(parseFloat(lat), parseFloat(lng));

				// Update map and marker
				if (map) {
					map.setView([parseFloat(lat), parseFloat(lng)], 15, {
						animate: true,
						duration: 0.5,
					});

					if (marker) {
						marker.setLatLng([parseFloat(lat), parseFloat(lng)]);
					} else {
						marker = L.marker([parseFloat(lat), parseFloat(lng)], {
							draggable: true,
						}).addTo(map);

						marker.on("dragend", function () {
							const position = marker.getLatLng();
							updateCoordinates(position.lat, position.lng);
						});
					}
				}

				console.log(
					"Đã lấy tọa độ từ Xã/Phường! Bạn có thể điều chỉnh lại trên bản đồ nếu cần.",
				);
			} else {
				// Fall back to province coordinates
				const provinceLat = $selectedOption.data("province-lat");
				const provinceLng = $selectedOption.data("province-lng");

				if (provinceLat && provinceLng) {
					updateCoordinates(parseFloat(provinceLat), parseFloat(provinceLng));

					if (map) {
						map.setView(
							[parseFloat(provinceLat), parseFloat(provinceLng)],
							12,
							{
								animate: true,
								duration: 0.5,
							},
						);

						if (marker) {
							marker.setLatLng([
								parseFloat(provinceLat),
								parseFloat(provinceLng),
							]);
						} else {
							marker = L.marker(
								[parseFloat(provinceLat), parseFloat(provinceLng)],
								{
									draggable: true,
								},
							).addTo(map);

							marker.on("dragend", function () {
								const position = marker.getLatLng();
								updateCoordinates(position.lat, position.lng);
							});
						}
					}

					alert(
						"Xã/Phường chưa có tọa độ, đã lấy tọa độ của Tỉnh/Thành phố. Bạn cần điều chỉnh lại vị trí chính xác trên bản đồ.",
					);
				} else {
					alert(
						"Xã/Phường và Tỉnh/Thành phố chưa có tọa độ. Vui lòng cập nhật tọa độ cho Xã/Phường hoặc Tỉnh/Thành phố trước.",
					);
				}
			}
		});
	});

	/**
	 * Restore saved province and ward selections from localStorage
	 */
	function restoreSelections() {
		const $provinceSelect = $(".ess-province-select");
		const $wardSelect = $(".ess-ward-select");

		// Skip if we're editing an existing item (has data already)
		if ($provinceSelect.val()) {
			return;
		}

		const savedProvinceId = localStorage.getItem("ess_selected_province");

		if (savedProvinceId && $provinceSelect.length) {
			// Set province value
			$provinceSelect.val(savedProvinceId);

			// Move map to province location if map exists
			if (map) {
				const $selectedOption = $provinceSelect.find("option:selected");
				const lat = $selectedOption.data("lat");
				const lng = $selectedOption.data("lng");

				if (lat && lng) {
					map.setView([parseFloat(lat), parseFloat(lng)], 10, {
						animate: true,
						duration: 0.5,
					});
				}
			}

			// Load wards for this province
			if ($wardSelect.length) {
				loadWards(savedProvinceId, $wardSelect, function () {
					// After wards are loaded, restore ward selection
					const savedWardId = localStorage.getItem("ess_selected_ward");
					if (savedWardId) {
						$wardSelect.val(savedWardId);

						// Move map to ward location after selection
						if (map) {
							const $selectedWardOption = $wardSelect.find("option:selected");
							const wardLat = $selectedWardOption.data("lat");
							const wardLng = $selectedWardOption.data("lng");

							if (wardLat && wardLng) {
								map.setView([parseFloat(wardLat), parseFloat(wardLng)], 13, {
									animate: true,
									duration: 0.5,
								});
							} else {
								// Fall back to province coordinates
								const provinceLat = $selectedWardOption.data("province-lat");
								const provinceLng = $selectedWardOption.data("province-lng");

								if (provinceLat && provinceLng) {
									map.setView(
										[parseFloat(provinceLat), parseFloat(provinceLng)],
										12,
										{
											animate: true,
											duration: 0.5,
										},
									);
								}
							}
						}
					}
				});
			}
		}
	}

	/**
	 * Load wards via AJAX
	 */
	function loadWards(provinceId, $wardSelect, callback) {
		$.ajax({
			url: essAdmin.ajaxUrl,
			type: "GET",
			data: {
				action: "ess_get_wards",
				province_id: provinceId,
				include_coordinates: 1, // Admin cần tọa độ để hiển thị map
			},
			beforeSend: function () {
				$wardSelect
					.html('<option value="">Đang tải...</option>')
					.prop("disabled", true);
			},
			success: function (response) {
				if (response.success && response.data) {
					let options = '<option value="">-- Chọn Xã/Phường --</option>';
					response.data.forEach(function (ward) {
						if (ward.status == 1) {
							// Add data attributes for coordinates
							const latAttr = ward.lat ? ` data-lat="${ward.lat}"` : "";
							const lngAttr = ward.lng ? ` data-lng="${ward.lng}"` : "";
							const provLatAttr = ward.province_lat
								? ` data-province-lat="${ward.province_lat}"`
								: "";
							const provLngAttr = ward.province_lng
								? ` data-province-lng="${ward.province_lng}"`
								: "";

							options += `<option value="${ward.id}"${latAttr}${lngAttr}${provLatAttr}${provLngAttr}>${ward.name}</option>`;
						}
					});
					$wardSelect.html(options).prop("disabled", false);

					// Call callback if provided
					if (typeof callback === "function") {
						callback();
					}
				}
			},
			error: function () {
				$wardSelect.html('<option value="">Lỗi tải dữ liệu</option>');
			},
		});
	}

	/**
	 * Initialize map picker
	 */
	function initMapPicker() {
		const $latInput = $("#lat");
		const $lngInput = $("#lng");

		// Get initial coordinates or use Vietnam center
		const initialLat = parseFloat($latInput.val()) || 16.0544068;
		const initialLng = parseFloat($lngInput.val()) || 108.2021667;
		const hasCoordinates = $latInput.val() && $lngInput.val();

		// Create map
		map = L.map("ess-map-picker").setView(
			[initialLat, initialLng],
			hasCoordinates ? 15 : 6,
		);

		// Add tile layer
		L.tileLayer(essAdmin.mapTileUrl, {
			attribution: essAdmin.mapAttribution,
			maxZoom: 19,
		}).addTo(map);

		// Add marker if coordinates exist
		if (hasCoordinates) {
			marker = L.marker([initialLat, initialLng], {
				draggable: true,
			}).addTo(map);

			// Update coordinates when marker is dragged
			marker.on("dragend", function () {
				const position = marker.getLatLng();
				updateCoordinates(position.lat, position.lng);
			});
		}

		// Add marker on map click
		map.on("click", function (e) {
			const lat = e.latlng.lat;
			const lng = e.latlng.lng;

			if (marker) {
				marker.setLatLng([lat, lng]);
			} else {
				marker = L.marker([lat, lng], {
					draggable: true,
				}).addTo(map);

				marker.on("dragend", function () {
					const position = marker.getLatLng();
					updateCoordinates(position.lat, position.lng);
				});
			}

			updateCoordinates(lat, lng);
		});

		// Update marker when coordinates are manually entered
		$latInput.add($lngInput).on("change", function () {
			const lat = parseFloat($latInput.val());
			const lng = parseFloat($lngInput.val());

			if (lat && lng && !isNaN(lat) && !isNaN(lng)) {
				if (marker) {
					marker.setLatLng([lat, lng]);
				} else {
					marker = L.marker([lat, lng], {
						draggable: true,
					}).addTo(map);

					marker.on("dragend", function () {
						const position = marker.getLatLng();
						updateCoordinates(position.lat, position.lng);
					});
				}
				map.setView([lat, lng], 15);
			}
		});
	}

	/**
	 * Update coordinate inputs
	 */
	function updateCoordinates(lat, lng) {
		$("#lat").val(lat.toFixed(7));
		$("#lng").val(lng.toFixed(7));
	}
})(jQuery);
