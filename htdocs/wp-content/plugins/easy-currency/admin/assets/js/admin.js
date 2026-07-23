(function ($) {
  var ECCWAdmin = {
    init: function () {
      this.currencyFieldsRepeater();
      this.eccwShortcodeCreation();
      this.eccwShortcodeDelete();
      this.pluginOptions();
      this.copyEccwShortcode();
      this.copyEccwShortcode();
      this.EccwShortcodeModal();
      this.SwitcherModalStyle();
      this.initializeEccwModalFormInputs();
      this.initializeRangeSlider();
      this.eccwTabSwitch();
      this.initSwitcherToggle();
      this.eccwSearchableShortcode();
      this.baseCurrencyChangeOption();
      this.removeTableRow();
      this.easyAutoUpdateExchangeRate();
      this.eccwGeobyCountry();
      this.currencyPaymentMethodTable();
      this.EccwaddNewfixedPriceRules();
      this.eccwFixedPriceValidation();
      this.eccwAddUserRolePricingRules();
      this.eccwUserRolePriceValidation();

      this.unbindEvents();
      this.bindEvents();
      this.initCurrencyDropdowns();
      this.currencyEditPanel();
      this.updateSingleCurrencyRate();
      this.initRowSortable();
      this.initSideSwitcherPreview();

      $(document)
        .on(
          "click.ECCWAdmin",
          ".eccw-notice .notice-dismiss",
          this.ignorePluginNotice
        )
        .on(
          "click.ECCWAdmin",
          ".eccw-settings-tabs .update-currency-rates",
          this.updateCurrecnyRates
        )
        .on(
          "change.ECCWAdmin",
          'select[name="options[currency_aggregator]"]',
          this.selectAggregator
        )
        .on(
          "click.ECCWAdmin",
          ".eccw-settings-tabs .add-currency",
          this.addCurrencyRow
        )
    },

    initializeEccwModalFormInputs: function (context = document) {
      // ---------- Range Slider ----------
      $(context)
        .find(".eccw-rang-input")
        .each(function () {
          const $input = $(this);

          if ($input.hasClass("initialized")) return;

          const unit = $input.attr("unit") || "";
          const value = $input.val();
          const $copy = $input
            .clone()
            .addClass("copied")
            .attr("type", "hidden");

          $input.after($copy).removeAttr("name").removeAttr("id");

          $input.addClass("initialized").ionRangeSlider({
            skin: "modern",
            min: 0,
            max: 600,
            from: value,
            postfix: unit,
            onStart: function (data) {
              $copy.val(data.from + unit);
            },
            onChange: function (data) {
              $copy.val(data.from + unit);
            },
          });

          const $resetBtn = $(
            '<button type="button" class="eccw-range-reset">Reset</button>'
          );
          $input.after($resetBtn);

          $resetBtn.on("click", function () {
            const slider = $input.data("ionRangeSlider");
            slider.update({ from: 0 });
            $copy.val("");
            $input.val("");
          });
        });

      // ---------- Color Picker ----------
      $(context)
        .find(".eccw-color-input,.eccw-border-picker")
        .wpColorPicker({
          change: function () {
            $(
              ".eccw-style-modal-switcher-save-btn, .eccw-style-modal-switcher-save-closebtn"
            ).prop("disabled", false);
          },
          clear: function () {
            $(
              ".eccw-style-modal-switcher-save-btn, .eccw-style-modal-switcher-save-closebtn"
            ).prop("disabled", false);
          },
        });

      $(context).on("click", ".wp-picker-clear", function () {
        $(
          ".eccw-style-modal-switcher-save-btn, .eccw-style-modal-switcher-save-closebtn"
        ).prop("disabled", false);
      });

      // ---------- Dimension Fields ----------
      $(context)
        .find(".eccw-dimension-input")
        .each(function () {
          let fields = $(this).attr("fields");
          let unit = $(this).attr("unit") || "";

          if (fields) {
            fields = JSON.parse(fields);
            const wrapper = $(
              '<div class="eccw-dimension-field-wrapper"></div>'
            );
            $(this).after(wrapper);

            $.each(fields, function (_, field) {
              wrapper.append(
                `<input type="${field.type}" name="${field.name}" value="${field.value}" placeholder="${field.placeholder}" class="eccw-input eccw-dimension-field"/>`
              );
            });

            wrapper.append(" " + unit);
          }
        });

      $(context).on("keyup", ".eccw-dimension-field", function () {
        $(this).parent().prev().val($(this).val());
      });
    },

    ajaxLoader: function (action) {
      if (action == "show") {
        $(".tabs.eccw-settings-tabs .ajax-loader").css("display", "flex");
      } else {
        $(".tabs.eccw-settings-tabs .ajax-loader").css("display", "none");
      }
    },
    showError: function (msg) {
      $(".eccw-err-msg").html(msg);
      $(".alert-error").stop(true, true).fadeIn();
      clearTimeout(ECCWAdmin._errorTimer);
      ECCWAdmin._errorTimer = setTimeout(function () {
        $(".alert-error").fadeOut();
      }, 5000);
    },
    showSuccess: function (msg) {
      var $toast = $("#eccw-toast-success");
      if (!$toast.length) {
        $toast = $('<div id="eccw-toast-success" class="eccw-toast eccw-toast-success"></div>').appendTo("body");
      }
      $toast.text(msg || "Saved").stop(true, true).fadeIn(150);
      setTimeout(function () { $toast.fadeOut(200); }, 1800);
    },
    /**
     * Dark error toast (matches the "Unable to update exchange rate" style):
     * red circular X icon, white message, optional Troubleshoot link.
     * Used for offline / API failures so the user gets clear feedback while
     * the existing rate values stay untouched.
     */
    showErrorToast: function (msg, opts) {
      opts = opts || {};
      var linkText = opts.linkText || "";
      var linkHref = opts.linkHref || "";

      var $toast = $("#eccw-toast-error");
      if (!$toast.length) {
        $toast = $(
          '<div id="eccw-toast-error" class="eccw-toast eccw-toast-error" role="alert" aria-live="assertive">' +
            '<span class="eccw-toast-error-icon" aria-hidden="true">' +
              '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>' +
            '</span>' +
            '<span class="eccw-toast-error-msg"></span>' +
            '<a class="eccw-toast-error-link" href="#" target="_blank" rel="noopener"></a>' +
          '</div>'
        ).appendTo("body");
        // Tell jQuery the toast's natural display is `flex` so subsequent
        // fadeIn/fadeOut cycles restore flex layout (icon/msg/link with gap)
        // instead of jQuery's default `block` for a <div>.
        $toast.css("display", "flex").hide();
      }

      $toast.find(".eccw-toast-error-msg").text(msg || "Something went wrong.");

      var $link = $toast.find(".eccw-toast-error-link");
      if (linkText) {
        $link.text(linkText + " →").attr("href", linkHref || "#").show();
      } else {
        $link.hide();
      }

      $toast.stop(true, true).fadeIn(150);
      clearTimeout(ECCWAdmin._errorToastTimer);
      ECCWAdmin._errorToastTimer = setTimeout(function () { $toast.fadeOut(250); }, 4500);
    },
    /**
     * Make the currency rows draggable so the user can reorder them. The
     * existing reindexRows() rewrites every input name to match the new DOM
     * order, so saving picks up the new sequence automatically.
     */
    initRowSortable: function () {
      var $tbody = $("#eccw-repeatable-fields-table tbody");
      if (!$tbody.length || typeof $tbody.sortable !== "function") return;

      $tbody.sortable({
        handle: ".eccw-sort-handle",
        items: "> tr",
        axis: "y",
        cursor: "grabbing",
        placeholder: "eccw-sort-placeholder",
        helper: function (e, tr) {
          // Lock cell widths during drag so the helper doesn't collapse.
          var $originals = tr.children();
          var $helper = tr.clone();
          $helper.children().each(function (index) {
            $(this).width($originals.eq(index).width());
          });
          return $helper;
        },
        start: function (e, ui) {
          ui.placeholder.height(ui.item.height());
        },
        update: function () {
          ECCWAdmin.reindexRows();
        },
      }).disableSelection();
    },
    confirmDialog: function (opts) {
      opts = opts || {};
      var title       = opts.title       || "Are you sure?";
      var message     = opts.message     || "";
      var confirmText = opts.confirmText || "Delete";
      var cancelText  = opts.cancelText  || "Cancel";
      var variant     = opts.variant     || "danger";

      return new Promise(function (resolve) {
        $("#eccw-confirm-modal").remove();

        var $modal = $(
          '<div id="eccw-confirm-modal" class="eccw-confirm-modal">' +
            '<div class="eccw-confirm-backdrop"></div>' +
            '<div class="eccw-confirm-dialog" role="dialog" aria-modal="true">' +
              '<div class="eccw-confirm-icon eccw-confirm-icon-' + variant + '">' +
                '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>' +
              '</div>' +
              '<h3 class="eccw-confirm-title"></h3>' +
              '<p class="eccw-confirm-message"></p>' +
              '<div class="eccw-confirm-actions">' +
                '<button type="button" class="button eccw-confirm-cancel"></button>' +
                '<button type="button" class="button eccw-confirm-ok eccw-confirm-ok-' + variant + '"></button>' +
              '</div>' +
            '</div>' +
          '</div>'
        );

        $modal.find(".eccw-confirm-title").text(title);
        $modal.find(".eccw-confirm-message").text(message);
        $modal.find(".eccw-confirm-cancel").text(cancelText);
        $modal.find(".eccw-confirm-ok").text(confirmText);

        $("body").append($modal);
        requestAnimationFrame(function () { $modal.addClass("eccw-confirm-open"); });

        function close(result) {
          $modal.removeClass("eccw-confirm-open");
          $(document).off("keydown.eccwConfirm");
          setTimeout(function () { $modal.remove(); }, 180);
          resolve(result);
        }

        $modal.find(".eccw-confirm-cancel, .eccw-confirm-backdrop").on("click", function () { close(false); });
        $modal.find(".eccw-confirm-ok").on("click", function () { close(true); });
        $(document).on("keydown.eccwConfirm", function (e) {
          if (e.key === "Escape") close(false);
          else if (e.key === "Enter") close(true);
        });

        setTimeout(function () { $modal.find(".eccw-confirm-ok").trigger("focus"); }, 50);
      });
    },
    selectAggregator: function (that) {
      let aggregator = $(this).val();
      let premiumAggregators = ["apilayer", "openexchangerates", "wise"];

      if (premiumAggregators.includes(aggregator)) {
        $(".eccw-currency-aggregator-api-key-input")
          .closest("tr")
          .css("display", "contents");
      } else {
        $(".eccw-currency-aggregator-api-key-input")
          .closest("tr")
          .css("display", "none");
      }

      if (aggregator === "custom") {
        $(".eccw-currency-aggregator-custom-hook-info").css("display", "");
      } else {
        $(".eccw-currency-aggregator-custom-hook-info").css("display", "none");
      }

      if (aggregator === "wise") {
        $(".eccw-currency-aggregator-wise-info").css("display", "");
      } else {
        $(".eccw-currency-aggregator-wise-info").css("display", "none");
      }
    },
    ignorePluginNotice: function (that) {
      let notice_id = $(this).parent().data("notice_id");

      $.ajax({
        type: "POST",
        url: eccw_vars.ajaxurl,
        data: {
          action: "eccw_ignore_plugin_notice",
          notice_id: notice_id,
          nonce: eccw_vars.nonce,
        },
        cache: false,
      });
    },
    pluginOptions: function (that) {
      // Show the first tab and hide the rest
      $("#tabs-nav li:first-child").addClass("active");
      $(".tab-content").hide();
      $(".tab-content:first").show();

      // Click function
      $("#tabs-nav li").click(function () {
        $("#tabs-nav li").removeClass("active");
        $(this).addClass("active");
        $(".tab-content").hide();

        var activeTab = $(this).find("a").attr("href");
        $(activeTab).fadeIn();
        return false;
      });

      let aggregator = $(".eccw-currency-aggregator-input").val();
      let premiumAggregators = ["apilayer", "openexchangerates", "wise"];

      if (premiumAggregators.includes(aggregator)) {
        $(".eccw-currency-aggregator-api-key-input")
          .closest("tr")
          .css("display", "contents");
      } else {
        $(".eccw-currency-aggregator-api-key-input")
          .closest("tr")
          .css("display", "none");
      }

      if (aggregator === "custom") {
        $(".eccw-currency-aggregator-custom-hook-info").css("display", "");
      } else {
        $(".eccw-currency-aggregator-custom-hook-info").css("display", "none");
      }

      if (aggregator === "wise") {
        $(".eccw-currency-aggregator-wise-info").css("display", "");
      } else {
        $(".eccw-currency-aggregator-wise-info").css("display", "none");
      }

      //enable range slider
    },
    currencyFieldsRepeater: function () {
      $('.eccw-settings-tabs input[type="checkbox"]').on("change", function () {
        if ($(this).is(":checked")) {
          $(this).val(1); // Set value to "yes" when checked
        } else {
          $(this).val(0); // Clear value when unchecked
        }
      });
    },
    updateCurrecnyRates: function (that) {
      let rateFields = $(".eccw-settings-tabs input.currency-rate");
      ECCWAdmin.ajaxLoader("show");

      let requestedCurrencies = [];

      $('select[name^="eccw_currency_table"][name$="[code]"]').each(function (
        index,
        element
      ) {
        // Wrap the DOM element in jQuery to use .val()
        requestedCurrencies.push($(element).val());
      });

      let aggregator = $(".eccw-currency-aggregator-input").val();
      let premiumAggregators = ["apilayer", "openexchangerates", "wise"];
      let apiKey = $(".eccw-currency-aggregator-api-key-input").val();
      let baseCurrency = $('input[name$="[base_currency]"]').val();

      let error = false;

      if (premiumAggregators.includes(aggregator)) {
        if (apiKey == "") {
          ECCWAdmin.showError(
            "Invalid API Credentials. Update Valid API Credentials and try again"
          );
          error = true;
          ECCWAdmin.ajaxLoader("hide");
        } else {
          $(".eccw-err-msg").html();
          $(".alert-error").fadeOut();
          error = false;
        }
      }
      //error = true;
      if (error != true) {
        $.ajax({
          type: "POST",
          url: eccw_vars.ajaxurl,
          data: {
            action: "eccw_update_currency_rates",
            requestedCurrencies: requestedCurrencies,
            baseCurrency: baseCurrency,
            nonce: eccw_vars.nonce,
          },
          cache: false,
          success: function (response) {
            ECCWAdmin.ajaxLoader("hide");

            if (response && response.success) {
              var ratesArray = Object.values(response.data || {});
              var anyValid = false;

              $(rateFields).each(function (index, element) {
                var rate = ratesArray[index] && ratesArray[index].rate;
                if (rate && parseFloat(rate) > 0) {
                  $(element).val(rate);
                  anyValid = true;
                }
                $(element).trigger("change");
              });

              if (!anyValid) {
                // Server returned success but no usable rates (typical when the
                // upstream aggregator was unreachable). Keep prior values, warn.
                ECCWAdmin.showErrorToast("Unable to update exchange rate.", {
                  linkText: "Troubleshoot",
                  linkHref: "https://documentation.themewant.com/docs/easy-currency-switcher/",
                });
              } else {
                ECCWAdmin.showSuccess("Exchange rates updated");
              }
            } else {
              ECCWAdmin.showErrorToast((response && response.data) || "Unable to update exchange rate.", {
                linkText: "Troubleshoot",
                linkHref: "https://documentation.themewant.com/docs/easy-currency-switcher/",
              });
            }
          },
          error: function () {
            // Network failure (offline, DNS, CORS, timeout, ...). Keep the
            // existing rate values exactly as they are and surface the toast.
            ECCWAdmin.ajaxLoader("hide");
            ECCWAdmin.showErrorToast("Unable to update exchange rate.", {
              linkText: "Troubleshoot",
              linkHref: "https://documentation.themewant.com/docs/easy-currency-switcher/",
            });
          },
        });
      }
    },
    loadCurrencyOptions: function () {
      return $.getJSON(
        eccw_vars.pluginURL + "/admin/assets/json/currency-countries.json"
      )
        .then(function (data) {
          var options = "";
          $.each(data, function (code, info) {
            var flag   = info.countries && info.countries[0] ? info.countries[0].toLowerCase() : "";
            var name   = info.name || code;
            var symbol = info.symbol || "";
            options += '<option value="' + code + '" data-flag="' + flag
              + '" data-name="' + name.replace(/"/g, "&quot;")
              + '" data-symbol="' + symbol.replace(/"/g, "&quot;")
              + '">' + code + " - " + name + "</option>";
          });
          return { html: options, data: data };
        })
        .catch(function () {
          console.error("Could not load currency-countries.json");
          return { html: '<option value="">Error loading currencies</option>', data: {} };
        });
    },
    reindexRows: function () {
      // Function to re-index all rows
      $("#eccw-repeatable-fields-table tbody tr").each(function (index) {
        // Update the name attributes of the input fields
        $(this)
          .find("input, select")
          .each(function () {
            var name = $(this).attr("name");
            // Update the index in the name attribute
            var updatedName = name.replace(/\[\d+\]/, "[" + index + "]");
            $(this).attr("name", updatedName);
          });
      });
    },
    addCurrencyRow: function () {
      var rowCount = $("#eccw-repeatable-fields-table tbody tr").length;

      if (
        window.eccwPROAdmin != null &&
        window.eccwPROAdmin.eccwProActivated == true
      ) {
        rowCount = -1;
      }

      if ( rowCount < 3 ) {
        ECCWAdmin.loadCurrencyOptions().then(function (result) {
          var svgEdit    = '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>';
          var svgRefresh = '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>';
          var svgDelete  = '<svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>';
          var svgSort    = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>';

          var row =
            '<tr data-index="' + rowCount + '">' +
            '<td class="eccw-col-sort"><span class="eccw-sort-handle" title="Drag to reorder">' + svgSort + '</span></td>' +
            '<td><input type="radio" name="eccw_currency_table[default]" value="" /></td>' +
            '<td>' +
            '<select class="easy-currency-dropdowneccw" name="eccw_currency_table[' + rowCount + '][code]">' + result.html + '</select>' +
            '<input type="hidden" class="easy-base-currency-hidden-field" name="eccw_currency_table[' + rowCount + '][base_currency]" value="' + (window.eccwBaseCurrency || '') + '" />' +
            '</td>' +
            '<td><input type="text" name="eccw_currency_table[' + rowCount + '][rate]" value="" class="currency-rate eccw-rate-input" /></td>' +
            '<td><span class="eccw-row-symbol"></span></td>' +
            '<td><span class="eccw-row-position">Left</span></td>' +
            '<td>' +
            '<div class="eccw-row-actions">' +
            '<button type="button" class="eccw-action-btn eccw-edit-row" title="Edit">' + svgEdit + '</button>' +
            '<button type="button" class="eccw-action-btn eccw-update-rate-row" title="Update Exchange Rate">' + svgRefresh + '</button>' +
            '<button type="button" class="eccw-action-btn eccw-delete-row remove-row" title="Delete">' + svgDelete + '</button>' +
            '</div>' +
            '<input type="hidden" name="eccw_currency_table[' + rowCount + '][symbol_position]" value="left" class="eccw-hidden-symbol-position" />' +
            '<input type="hidden" name="eccw_currency_table[' + rowCount + '][decimal]" value="2" class="eccw-hidden-decimal" />' +
            '<input type="hidden" name="eccw_currency_table[' + rowCount + '][decimal_separator]" value="." class="eccw-hidden-decimal-sep" />' +
            '<input type="hidden" name="eccw_currency_table[' + rowCount + '][thousand_separator]" value="," class="eccw-hidden-thousand-sep" />' +
            '<input type="hidden" name="eccw_currency_table[' + rowCount + '][custom_symbol]" value="" class="eccw-hidden-custom-symbol" />' +
            '<input type="hidden" name="eccw_currency_table[' + rowCount + '][extra_fee]" value="" class="eccw-hidden-extra-fee" />' +
            '<input type="hidden" name="eccw_currency_table[' + rowCount + '][extra_fee_type]" value="fixed" class="eccw-hidden-extra-fee-type" />' +
            '<input type="hidden" name="eccw_currency_table[' + rowCount + '][rounding]" value="disable" class="eccw-hidden-rounding" />' +
            '</td>' +
            '</tr>';

          var $row = $(row);
          $("#eccw-repeatable-fields-table tbody").append($row);

          var $codeSelect = $row.find(".easy-currency-dropdowneccw");
          var firstCurrency = $codeSelect.val();
          $row.find("input[type=radio]").val(firstCurrency);
          $codeSelect.attr("data-initial-code", firstCurrency || "");

          var $firstOpt = $codeSelect.find("option:selected");
          var firstSym = $firstOpt.length ? ($firstOpt[0].getAttribute("data-symbol") || "") : "";
          $row.find(".eccw-hidden-custom-symbol").val(firstSym);
          $row.find(".eccw-row-symbol").text(firstSym);

          ECCWAdmin.initCurrencyDropdowns($row);
          ECCWAdmin.reindexRows();

          if (firstCurrency) {
            ECCWAdmin.autoFetchSingleRate($row, firstCurrency);
          }
        });
      } else {
        ECCWAdmin.showError(
          "Can't add more currencies. Please upgrade to our Premium Version to add more!"
        );
      }
    },
    removeCurrencyRow: function (that) {
      var $tr = $(that).closest("tr");        
      var $tbody = $tr.closest("tbody");  
      var rowCount = $tbody.find("tr").length;

      if (rowCount > 1) {
          $tr.remove();
          ECCWAdmin.reindexRows();
      } else {
          alert("Cannot remove the last remaining currency row.");
      }
    },

    // shortcode generator js
    eccwShortcodeCreation: function () {
      $(".eccw-shortcode-popup-form").on("click", function (e) {
        e.preventDefault();
        $(".eccw-shortcode-modal, .eccw-modal-overlay").fadeIn();
      });

      $("#eccw-close-modal, #eccw-modal-overlay").on("click", function () {
        $("#eccw-shortcode-modal, #eccw-modal-overlay").fadeOut();
      });

      // Handle form submit with AJAX
      $(".create-shortcode-submit-button").on("click", function (e) {
        e.preventDefault();

        let formData = $("#eccw-shortcode-modal :input").serialize();
        console.log(formData);

        $.post(
          eccw_vars.ajaxurl,
          {
            action: "eccw_create_shortcode",
            nonce: eccw_vars.nonce,
            form_data: formData,
          },
          function (response) {
            if (response.success) {
              const id = response.data.id;
              const code = response.data.shortcode;
              const card = `
                          <div class="eccw-designer-card">
                              <div class="eccw-designer-info">
                                  <div class="eccw-shortcode-box">
                                      <input type="text" readonly class="eccw-shortcode-input" value="${code}">
                                      <button type="button" class="eccw-copy-btn" title="Copy shortcode">📋</button>
                                  </div>
                              </div>
                              <div class="eccw-designer-actions">
                                  <button class="eccw-btn-edit" data-id="${id}">Edit</button>
                                  <button class="eccw-btn-delete" data-id="${id}">Delete</button>
                              </div>
                          </div>`;

              $(".eccw-designer-list").prepend(card);

              $("#eccw-shortcode-modal, #eccw-modal-overlay").fadeOut();
              $("#eccw-shortcode-modal :input").val("");
            } else {
              alert(response.data || "Error creating shortcode");
            }
          }
        );
      });
    },

    // shortcode delete js

    eccwShortcodeDelete: function () {
      $(document).on("click", ".eccw-btn-delete", function (e) {
        if (!confirm("Are you sure you want to delete this shortcode?")) return;

        const id = $(this).data("id");

        $.post(
          eccw_vars.ajaxurl,
          {
            action: "eccw_delete_shortcode",
            nonce: eccw_vars.nonce,
            id: id,
          },
          function (response) {
            if (response.success) {
              card.remove();
            } else {
              alert(response.data || "Failed to delete shortcode.");
            }
          }
        );
      });
    },

    // shortcode copy js

    copyEccwShortcode: function () {
      $(document).on("click", ".eccw-copy-btn", function () {
        const input = $(this).siblings(".eccw-shortcode-input")[0];
        input.select();
        input.setSelectionRange(0, 99999);

        try {
          document.execCommand("copy");

          $(".eccw-copy-btn").each(function () {
            $(this).html(
              `<img draggable="false" role="img" class="emoji" alt="📋" src="${eccw_vars.pluginURL}/admin/assets/img/svg/copy.svg">`
            );
          });

          const button = $(this);
          button.html(
            `<img draggable="false" role="img" class="emoji" alt="✅" src="${eccw_vars.pluginURL}/admin/assets/img/svg/mark.svg">`
          );

          setTimeout(() => {
            button.html(
               `<img draggable="false" role="img" class="emoji" alt="📋" src="${eccw_vars.pluginURL}/admin/assets/img/svg/copy.svg">`
            );
          }, 5000);
        } catch (err) {
          alert("Failed to copy");
        }
      });
    },

    // shortcode modal js

    EccwShortcodeModal: function () {
      $(document).ready(function ($) {
        let currentShortcodeId = null;
        let switcherType = null;

        $(document).on("click", ".eccw-btn-edit", function (e) {
          e.preventDefault();

          switcherType = $(this).data("switchertype");
          currentShortcodeId = $(this).data("id");

          $("#eccw-style-modal-switcher-id").val(currentShortcodeId);
          $("#eccw-style-modal-switcher-type").val(switcherType);

          $(".eccw-style-modal-switcher-form").empty();
          $(".eccw-tab-btn").removeClass("active");
          $(".eccw-tab-btn[data-tab='eccw_general_tab']").addClass("active");

          $(".eccw-style-modal-switcher-form").attr(
            "data-eccwtab",
            "eccw_general_tab"
          );

          eccwLoadModalTabContent(
            currentShortcodeId,
            "eccw_general_tab",
            false,
            function () {
              $("#eccw-style-modal-switcher").fadeIn();
            }
          );
        });

        // Tab click event
        $(document).on("click", ".eccw-tab-btn", function (e) {
          e.preventDefault();
          let tabKey = $(this).data("tab");

          console.log(tabKey);

          if (!currentShortcodeId) return;

          $(".eccw-tab-btn").removeClass("active");
          $(this).addClass("active");

          $(".eccw-style-modal-switcher-form").attr("data-eccwtab", tabKey);

          eccwLoadModalTabContent(
            currentShortcodeId,
            tabKey,
            true,
            function () {}
          );
        });

        function eccwLoadModalTabContent(
          shortcodeId,
          tabKey,
          animate,
          callback
        ) {
          let $formWrapper = $(".eccw-style-modal-switcher-form");

          let fixedHeight = $formWrapper.outerHeight();
          $formWrapper.css("min-height", fixedHeight + "px");

          if (animate) {
            $formWrapper.addClass("eccw-loading");
          }

          $.post(
            eccw_vars.ajaxurl,
            {
              action: "eccw_load_modal_content",
              shortcode_id: shortcodeId,
              tab_key: tabKey,
              nonce: eccw_vars.nonce,
            },
            function (response) {
              if (response.success) {
                if (animate) {
                  $formWrapper.fadeOut(150, function () {
                    $formWrapper
                      .html(response.data.html)
                      .fadeIn(150, function () {
                        $formWrapper.css("min-height", "");
                        $formWrapper.removeClass("eccw-loading");
                        ECCWAdmin.initializeEccwModalFormInputs($formWrapper);

                        bindSaveButtonEnable();
                        ECCWAdmin.initializeRangeSlider();
                        if (callback) callback();
                      });
                  });
                } else {
                  $formWrapper.html(response.data.html);
                  ECCWAdmin.initializeEccwModalFormInputs($formWrapper);
                  $formWrapper.css("min-height", "");
                  ECCWAdmin.initializeRangeSlider();
                  if (callback) callback();
                }
              } else {
                alert("Failed to load modal content.");
                $formWrapper.css("min-height", "");
                if (callback) callback();
              }
            }
          );
        }

        // Close modal
        $(".eccw-style-modal-switcher-close")
          .off("click")
          .on("click", function () {
            closeEccwModal();
          });

        $("#eccw-style-modal-switcher, .eccw-shortcode-modal")
          .off("click")
          .on("click", function (event) {
            if (
              event.target.id === "eccw-style-modal-switcher" ||
              event.target.id === "eccw-shortcode-modal"
            ) {
              closeEccwModal();
            }
          });

        function closeEccwModal() {
          $(
            "#eccw-style-modal-switcher, .eccw-shortcode-modal,.eccw-modal-overlay"
          ).fadeOut();
        }
      });
    },

    SwitcherModalStyle: function () {
      function saveStyleAndMaybeClose(shouldClose) {
        let form = $(".eccw-style-modal-switcher-form");
        let shortcodeId = $("#eccw-style-modal-switcher-id").val();
        let serializedData = form.find(":input").serializeArray();

        serializedData.push(
          { name: "action", value: "eccw_save_shortcode_style" },
          { name: "sd_id", value: shortcodeId },
          { name: "nonce", value: eccw_vars.nonce }
        );

        $.post(eccw_vars.ajaxurl, serializedData, function (response) {
          if (response.success) {
            if (shouldClose) {
              $("#eccw-style-modal-switcher").fadeOut();
            }
            $(
              ".eccw-style-modal-switcher-save-btn, .eccw-style-modal-switcher-save-closebtn"
            ).prop("disabled", true);
          }
        });
      }

      $(".eccw-style-modal-switcher-save-btn").on("click", function (e) {
        e.preventDefault();
        saveStyleAndMaybeClose(false);
      });

      $(".eccw-style-modal-switcher-save-closebtn").on("click", function (e) {
        e.preventDefault();
        saveStyleAndMaybeClose(true);
      });
    },

    initializeRangeSlider: function () {
      function initializeSliders() {
        $(".eccw-slider-range")
          .off("input change")
          .on("input change", function () {
            let sliderId = $(this).attr("id");
            let escapedId = sliderId.replace(/([\[\]])/g, "\\$1");
            $("#" + escapedId + "_value").val($(this).val());
          });

        $(".eccw-slider-range-value")
          .off("input change")
          .on("input change", function () {
            let numberInputId = $(this).attr("id");
            let sliderId = numberInputId.replace(/_value$/, "");
            let escapedSliderId = sliderId.replace(/([\[\]])/g, "\\$1");

            let newVal = $(this).val();

            if (newVal === "") {
              $("#" + escapedSliderId).val("");
              return;
            }

            let $slider = $("#" + escapedSliderId);
            let min = parseInt($slider.attr("min"), 10);
            let max = parseInt($slider.attr("max"), 10);

            newVal = Math.min(Math.max(parseInt(newVal, 10), min), max);

            $(this).val(newVal);
            $slider.val(newVal);
          });
      }

      initializeSliders();
    },

    eccwTabSwitch: function () {
      $(document).on("click", ".eccw-tab-toggle .eccw-tab-option", function () {
        let $this = $(this);
        let value = $this.data("value");
        let $wrapper = $this.closest(".eccw-tab-toggle");

        $wrapper.find(".eccw-tab-option").removeClass("active");
        $this.addClass("active");

        let inputName = $wrapper.data("input");
        $('input[name="' + inputName + '"]')
          .val(value)
          .trigger("change");
      });
    },

    initSwitcherToggle: function (panelSelector, checkboxName) {
      var $panel = $(panelSelector);

      if (!$panel.length) return;

      function toggleSwitcherFields() {
        var isChecked = $panel
          .find('input[name="' + checkboxName + '"]')
          .is(":checked");
        var $targets = $panel.find(
          ".eccw-switcher-ui-control, .eccw-position-settings, .eccw-sticky-elements-display, .eccw-sticky-color-style-display"
        );
        const $targetFields = $(
          ".eccw-searchable-select-dropdown, .eccw-switcher-single-product-hook"
        ).closest("tr");

        if (isChecked) {
          $targets.slideDown();
          $targetFields.slideDown();
          toggleTemplateSpecificFields();
        } else {
          $targets.slideUp();
          $targetFields.slideUp();
          $targets.add(".eccw-sticky-ccode-color-style-display").slideUp();
        }
      }

      function toggleTemplateSpecificFields() {
        var selectedTemplate = $panel
          .find('input[name="design[switcher_sticky][template]"]:checked')
          .val();

        if (selectedTemplate === "eccw_sticky_template_2") {
          $panel.find(".eccw-sticky-ccode-color-style-display").slideDown();
        } else {
          $panel.find(".eccw-sticky-ccode-color-style-display").slideUp();
        }
      }

      toggleSwitcherFields();

      $panel
        .find('input[name="' + checkboxName + '"]')
        .on("change", function () {
          toggleSwitcherFields();
        });
      $panel.on(
        "change",
        'input[name="design[switcher_sticky][template]"]',
        toggleTemplateSpecificFields
      );
    },

    eccwSearchableShortcode: function () {
      $("#options\\[eccw_shortcode_show_on_product_pages\\]").select2({
        ajax: {
          url: eccw_vars.ajaxurl,
          dataType: "json",
          delay: 250,
          data: function (params) {
            return {
              action: "eccw_search_shortcode",
              q: params.term,
              nonce: eccw_vars.nonce,
            };
          },
          processResults: function (data) {
            return {
              results: data.items,
            };
          },
          cache: true,
        },
        placeholder: "Search Shortcode...",
        minimumInputLength: 3,
        allowClear: true,
        width: "400px",
        templateResult: function (data) {
          return data.text;
        },
        language: {
          inputTooShort: function () {
            return "Please enter 3 or more character";
          },
          noResults: function () {
            return "No matches found";
          },
        },
      });

      $("#eccw-menu-shortcode-id").select2({
        ajax: {
          url: eccw_vars.ajaxurl,
          dataType: "json",
          delay: 250,
          data: function (params) {
            return {
              action: "eccw_search_shortcode",
              q: params.term,
              nonce: eccw_vars.nonce,
            };
          },
          processResults: function (data) {
            return {
              results: data.items,
            };
          },
          cache: true,
        },
        placeholder: "Search Shortcode...",
        minimumInputLength: 3,
        allowClear: true,
        width: "300px",
        templateResult: function (data) {
          return data.text;
        },
        language: {
          inputTooShort: function () {
            return "Please enter 3 or more character";
          },
          noResults: function () {
            return "No matches found";
          },
        },
      });
    },

    baseCurrencyChangeOption: function () {

      var eccwPageReady = false;
      setTimeout(function () { eccwPageReady = true; }, 800);

      $('select[name^="eccw_currency_table"][name$="[code]"]').each(function () {
        $(this).attr("data-initial-code", $(this).val() || "");
      });

      $(".easy-currency-table").on(
        "change",
        'select[name^="eccw_currency_table"][name$="[code]"]',
        function () {
          var $select = $(this);
          var $tr = $select.closest("tr");
          var $radio = $tr.find(
            'input[type="radio"][name^="eccw_currency_table[default]"]'
          );
          var newVal     = $select.val();
          var initialVal = $select.attr("data-initial-code") || "";

          $radio.val(newVal);

          if (!eccwPageReady) return;
          if (newVal === initialVal) return;

          $select.attr("data-initial-code", newVal);

          var $opt      = $select.find("option:selected");
          var nativeSym = $opt.length ? ($opt[0].getAttribute("data-symbol") || "") : "";

          $tr.find(".eccw-hidden-custom-symbol").val(nativeSym);
          $tr.find(".eccw-hidden-symbol-position").val("left");
          $tr.find(".eccw-hidden-decimal").val("2");
          $tr.find(".eccw-hidden-decimal-sep").val(".");
          $tr.find(".eccw-hidden-thousand-sep").val(",");
          $tr.find(".eccw-hidden-rounding").val("disable");

          $tr.find(".eccw-row-symbol").text(nativeSym);
          $tr.find(".eccw-row-position").text("Left");

          ECCWAdmin.autoFetchSingleRate($tr, newVal);
        }
      );

      $(".easy-currency-table").on(
        "click",
        'input[type="radio"][name^="eccw_currency_table[default]"]',
        function () {
          var $tr = $(this).closest("tr");
          var selectedCurrency = $tr.find(
            'select[name^="eccw_currency_table"][name$="[code]"]'
          ).val();

          $tr.find(".easy-base-currency-hidden-field").val(selectedCurrency);

          console.log("Base currency changed to:", selectedCurrency);
        }
      );
    },

    removeTableRow: function() {

      function removeCurrencyRow(event) {
          event.preventDefault();

          var $tr      = $(this).closest("tr");
          var $tbody   = $tr.closest("tbody");
          var rowCount = $tbody.find("tr").length;
          var code     = $tr.find(".easy-currency-dropdowneccw").val() || "";

          if ($tr.hasClass("easy-base-currency")) {
              ECCWAdmin.showError("Cannot remove the base currency row.");
              return;
          }
          if (rowCount <= 1) {
              ECCWAdmin.showError("Cannot remove the last remaining currency row.");
              return;
          }

          var $btn = $(this);
          var label = code ? code : "this currency";

          ECCWAdmin.confirmDialog({
              title:       "Delete currency?",
              message:     "Are you sure you want to delete " + label + "? This action cannot be undone.",
              confirmText: "Delete",
              cancelText:  "Cancel",
              variant:     "danger",
          }).then(function (ok) {
              if (!ok) return;

              $btn.prop("disabled", true);

              if ( ! code ) {
                  $tr.remove();
                  ECCWAdmin.reindexRows();
                  ECCWAdmin.showSuccess("Currency removed");
                  return;
              }

              $.ajax({
                  type: "POST",
                  url:  eccw_vars.ajaxurl,
                  data: {
                      action: "eccw_delete_currency_row",
                      nonce:  eccw_vars.nonce,
                      code:   code,
                  },
              })
                  .done(function (response) {
                      if (response && response.success) {
                          $tr.remove();
                          ECCWAdmin.reindexRows();
                          ECCWAdmin.showSuccess("Currency deleted");
                      } else {
                          $btn.prop("disabled", false);
                          var msg = (response && response.data) ? response.data : "Delete failed";
                          ECCWAdmin.showError(msg);
                      }
                  })
                  .fail(function () {
                      $btn.prop("disabled", false);
                      ECCWAdmin.showError("Delete failed. Please try again.");
                  });
          });
      }

      $(document).on("click", ".eccw-settings-tabs .remove-row", removeCurrencyRow);
    },

    easyAutoUpdateExchangeRate: function() {
      function toggleAutoUpdateInterval() {
       
        let isEnabled = $('input[name="advanced_settings[eccw_enable_auto_update]"]:checked').length > 0;

        if (isEnabled) {
          $('#advanced_settings\\[eccw_auto_update_exchange_rate\\]').closest('tr').show();
        } else {
          $('#advanced_settings\\[eccw_auto_update_exchange_rate\\]').closest('tr').hide();
        }
      }

      toggleAutoUpdateInterval();

      $(document).on('change', 'input[name="advanced_settings[eccw_enable_auto_update]"]', function() {
        toggleAutoUpdateInterval();
      });
    },

    eccwGeobyCountry: function() {
      $(".eccw-geo-country-table .eccw-searchable-country-select.pro-disabled").hover(
        function () {
          var $select = $(this);
          var $tooltip = $(
            '<div class="eccw-pro-tooltip">This feature is available in Pro version</div>'
          );

          $("body").append($tooltip);

          var offset = $select.offset();
          $tooltip
            .css({
              top: offset.top - $tooltip.outerHeight() - 8,
              left: offset.left,
              position: "absolute",
              background: "#333",
              color: "#fff",
              padding: "5px 10px",
              "border-radius": "4px",
              "font-size": "12px",
              "z-index": 999,
              display: "none",
            })
            .fadeIn(200);

          $select.data("proTooltip", $tooltip);
        },
        function () {
          var $tooltip = $(this).data("proTooltip");
          if ($tooltip) {
            $tooltip.fadeOut(200, function () {
              $(this).remove();
            });
          }
        }
      );
    },

    currencyPaymentMethodTable: function() {
      $(document).ready(function($){
          var $checkbox = $('input[name="checkout_settings[eccw_checkout_currency]"]');
          var $tableElements = $('.eccw-payment-rule-bycurrency-table-list, .eccw-currency-by-payment-rule, .eccw-currency-payment-table-list');

          // Initial check on page load
          if( !$checkbox.is(':checked') ) {
              $tableElements.hide();
          } else {
              $tableElements.show();
          }

          // Checkbox toggle
          $checkbox.on('change', function(){
              if( $(this).is(':checked') ) {
                  $tableElements.slideDown();
              } else {
                  $tableElements.slideUp();
              }
          });
      });
    },

    EccwaddNewfixedPriceRules: function () {
      let countries = eccw_vars.countries;
      console.log(countries);

      $(".eccw_fixed_price_options_group .add_fixed_price_rule").on("click", function () {
        let index = $("#eccw_pricing_fixed_rules_container .fixed_price_rule_item").length;
        let countryOptions = '<option value="">Select Country</option>';

        $.each(countries, function (code, name) {
          countryOptions +=
            '<option value="' + code + '">' + name + "</option>";
        });

        let newRow = `<div class="fixed_price_rule_item">
                    <input type="text" name="eccw_pricing_fixed_rules[${index}][regular_price]" placeholder="Regular Price" class="eccw_fixed_regular_price_input">
                    <input type="text" name="eccw_pricing_fixed_rules[${index}][sale_price]" placeholder="Sale Price" class="eccw_fixed_sale_price_input">
                    <select name="eccw_pricing_fixed_rules[${index}][country]" class="eccw_fixed_price_country_select">
                        ${countryOptions}
                    </select>
                    <button type="button" class="remove_fixed_price_rule button">Remove</button>
                </div>`;

        $("#eccw_pricing_fixed_rules_container").append(newRow);
      });

      $(document).on("click", ".remove_fixed_price_rule", function () {
        $(this).closest(".fixed_price_rule_item").remove();
      });
    },

    eccwFixedPriceValidation: function() {
        $(document).on('input blur', '.eccw_fixed_regular_price_input, .eccw_fixed_sale_price_input', function() {
          let $item    = $(this).closest('.fixed_price_rule_item');
          let regular  = parseFloat($item.find('.eccw_fixed_regular_price_input').val());
          let sale     = parseFloat($item.find('.eccw_fixed_sale_price_input').val());

          if ((isNaN(regular) || regular === '') && !isNaN(sale)) {
              alert("⚠️ Sale Price requires Regular Price!");
              $item.find('.eccw_fixed_sale_price_input').val('');
          }

          if (!isNaN(regular) && !isNaN(sale) && sale >= regular) {
              alert("⚠️ Sale Price must be smaller than Regular Price!");
              $item.find('.eccw_fixed_sale_price_input').val('');
          }
      });
    },

    eccwAddUserRolePricingRules: function () {
      var roles = (typeof eccw_vars !== 'undefined' && eccw_vars.user_roles) ? eccw_vars.user_roles : {};

      $(".eccw_user_role_pricing_options_group .add_user_role_rule").on("click", function () {
        var index = $("#eccw_user_role_rules_container .eccw_user_role_rule_item").length;

        var roleOptions = '<option value="">' + (typeof eccw_vars !== 'undefined' ? 'Select User Role' : 'Select User Role') + '</option>';
        $.each(roles, function (roleKey, roleName) {
          roleOptions += '<option value="' + roleKey + '">' + roleName + '</option>';
        });

        var newRow = '<div class="eccw_user_role_rule_item">' +
          '<select name="eccw_pricing_user_role_rules[' + index + '][role]" class="eccw_user_role_select">' + roleOptions + '</select>' +
          '<input type="text" name="eccw_pricing_user_role_rules[' + index + '][regular_price]" placeholder="Regular Price" class="eccw_role_regular_price_input">' +
          '<input type="text" name="eccw_pricing_user_role_rules[' + index + '][sale_price]" placeholder="Sale Price" class="eccw_role_sale_price_input">' +
          '<button type="button" class="remove_user_role_rule button">Remove</button>' +
          '</div>';

        $("#eccw_user_role_rules_container").append(newRow);
      });

      $(document).on("click", ".remove_user_role_rule", function () {
        $(this).closest(".eccw_user_role_rule_item").remove();
      });
    },

    eccwUserRolePriceValidation: function () {
      $(document).on('input blur', '.eccw_role_regular_price_input, .eccw_role_sale_price_input', function () {
        var $item   = $(this).closest('.eccw_user_role_rule_item');
        var regular = parseFloat($item.find('.eccw_role_regular_price_input').val());
        var sale    = parseFloat($item.find('.eccw_role_sale_price_input').val());

        if ((isNaN(regular) || regular === '') && !isNaN(sale)) {
          alert("⚠️ Sale Price requires Regular Price!");
          $item.find('.eccw_role_sale_price_input').val('');
        }

        if (!isNaN(regular) && !isNaN(sale) && sale >= regular) {
          alert("⚠️ Sale Price must be smaller than Regular Price!");
          $item.find('.eccw_role_sale_price_input').val('');
        }
      });
    },

    bindEvents: function () {
      $(document).on(
        "click.ecswBaseCurrency",
        'input[type="radio"][name="eccw_currency_table[default]"]',
        this.handleBaseCurrencySelect
      );
    },

    unbindEvents: function () {
      $(document).off("click.ecswBaseCurrency");
    },

    handleBaseCurrencySelect: function () {
      let $row = $(this).closest("tr");
      let $rateInput = $row.find("input.currency-rate");
      let $currencySelect = $row.find("select.easy-currency-dropdownecsw");
      let selectedCode = $currencySelect.val();

      $("tr.easy-base-currency").removeClass("easy-base-currency");

      let $hiddenInputs = $('input[type="hidden"][name*="[base_currency]"]');
      $hiddenInputs.val(selectedCode);

      if ($rateInput.val().trim() === "") {
        $rateInput.val("1");
      }
    },

    initCurrencyDropdowns: function ($context) {
      var pluginURL = eccw_vars.pluginURL;
      var $scope = $context ? $context : $(document);

      function getAttr(el, attr) {
        return (el && el.getAttribute) ? (el.getAttribute(attr) || "") : "";
      }

      function formatOption(option) {
        if (!option.id) return option.text || "";
        var flag = getAttr(option.element, "data-flag");
        var name = getAttr(option.element, "data-name") || option.id;
        var el = document.createElement("span");
        el.className = "eccw-select2-option";
        if (flag) {
          var img = document.createElement("img");
          img.src = pluginURL + "public/assets/images/flags/" + flag.toLowerCase() + ".png";
          img.className = "eccw-select2-flag";
          img.onerror = function () { this.style.display = "none"; };
          el.appendChild(img);
        }
        var text = document.createElement("span");
        var strong = document.createElement("strong");
        strong.textContent = option.id;
        text.appendChild(strong);
        text.appendChild(document.createTextNode(" \u2014 " + name));
        el.appendChild(text);
        return el;
      }

      function renderSelectionBox($select) {
        var code = $select.val();
        if (!code) return;
        var $opt = $select.find("option[value='" + code + "']");
        var flag = $opt.length ? ($opt[0].getAttribute("data-flag") || "") : "";
        var $rendered = $select.nextAll(".select2-container").first()
                          .find(".select2-selection__rendered");
        if (!$rendered.length) return;
        $rendered.empty();
        if (flag) {
          var img = document.createElement("img");
          img.src = pluginURL + "public/assets/images/flags/" + flag.toLowerCase() + ".png";
          img.className = "eccw-select2-flag";
          img.onerror = function () { this.style.display = "none"; };
          $rendered.append(img);
          $rendered.append(document.createTextNode("\u00a0"));
        }
        var strong = document.createElement("strong");
        strong.textContent = code;
        $rendered.append(strong);
      }

      $scope.find(".easy-currency-dropdowneccw").each(function () {
        if ($(this).hasClass("select2-hidden-accessible")) return;
        var $select = $(this);
        $select.select2({
          templateResult: formatOption,
          width: "100%",
        });
        setTimeout(function () { renderSelectionBox($select); }, 0);
        $select.on("change.eccwFlag", function () {
          renderSelectionBox($(this));
        });
      });
    },

    persistCurrencyRate: function (currencyCode, rate) {
      return $.ajax({
        type: "POST",
        url: eccw_vars.ajaxurl,
        data: {
          action: "eccw_save_currency_rate",
          nonce:  eccw_vars.nonce,
          code:   currencyCode,
          rate:   rate,
        },
      });
    },

    autoFetchSingleRate: function ($tr, currencyCode) {
      var baseCurrency = $tr.find(".easy-base-currency-hidden-field").val()
        || $('input[name$="[base_currency]"]').first().val()
        || window.eccwBaseCurrency;

      var $rateInput = $tr.find("input.currency-rate");

      if (!currencyCode) return;

      // Same currency selected as base — rate is 1.
      if (baseCurrency && currencyCode === baseCurrency) {
        $rateInput.val(1).trigger("change");
        ECCWAdmin.persistCurrencyRate(currencyCode, 1);
        return;
      }

      if (!baseCurrency) {
        ECCWAdmin.showError("Base currency is not set. Select a base currency first.");
        return;
      }

      // Visual loading state on the rate field.
      var prevVal = $rateInput.val();
      $rateInput.prop("disabled", true).val("").attr("placeholder", "Fetching...");

      $.ajax({
        type: "POST",
        url: eccw_vars.ajaxurl,
        data: {
          action: "eccw_update_currency_rates",
          requestedCurrencies: [currencyCode],
          baseCurrency: baseCurrency,
          nonce: eccw_vars.nonce,
        },
        success: function (response) {
          $rateInput.prop("disabled", false).removeAttr("placeholder");

          if (response && response.success && response.data && response.data[currencyCode]) {
            var rate = response.data[currencyCode].rate;
            if (rate && parseFloat(rate) > 0) {
              $rateInput.val(rate).trigger("change");
              ECCWAdmin.persistCurrencyRate(currencyCode, rate);
              return;
            }
          }

          $rateInput.val(prevVal);
          ECCWAdmin.showErrorToast("Unable to update exchange rate.", {
            linkText: "Troubleshoot",
            linkHref: "https://documentation.themewant.com/docs/easy-currency-switcher/",
          });
        },
        error: function () {
          $rateInput.prop("disabled", false).removeAttr("placeholder").val(prevVal);
          ECCWAdmin.showErrorToast("Unable to update exchange rate.", {
            linkText: "Troubleshoot",
            linkHref: "https://documentation.themewant.com/docs/easy-currency-switcher/",
          });
        },
      });
    },

    updateSingleCurrencyRate: function () {
      $(document).on("click", ".eccw-update-rate-row", function () {
        var $tr          = $(this).closest("tr");
        var currencyCode = $tr.find(".easy-currency-dropdowneccw").val();
        var baseCurrency = $tr.find(".easy-base-currency-hidden-field").val()
          || $('input[name$="[base_currency]"]').first().val()
          || window.eccwBaseCurrency;

        if (!currencyCode || !baseCurrency) return;

        var $btn = $(this);
        $btn.addClass("eccw-spinning");

        $.ajax({
          type: "POST",
          url: eccw_vars.ajaxurl,
          data: {
            action: "eccw_update_currency_rates",
            requestedCurrencies: [currencyCode],
            baseCurrency: baseCurrency,
            nonce: eccw_vars.nonce,
          },
          success: function (response) {
            if (response.success && response.data[currencyCode] && response.data[currencyCode].rate) {
              var rate = response.data[currencyCode].rate;
              $tr.find("input.currency-rate").val(rate).trigger("change");

              ECCWAdmin.persistCurrencyRate(currencyCode, rate)
                .done(function (saveResp) {
                  $btn.removeClass("eccw-spinning");
                  if (saveResp && saveResp.success) {
                    ECCWAdmin.showSuccess("Exchange rate updated");
                  } else {
                    ECCWAdmin.showError((saveResp && saveResp.data) || "Rate save failed");
                  }
                })
                .fail(function () {
                  $btn.removeClass("eccw-spinning");
                  ECCWAdmin.showError("Rate save failed. Please try again.");
                });
            } else {
              $btn.removeClass("eccw-spinning");
              ECCWAdmin.showErrorToast("Unable to update exchange rate.", {
                linkText: "Troubleshoot",
                linkHref: "https://documentation.themewant.com/docs/easy-currency-switcher/",
              });
            }
          },
          error: function () {
            $btn.removeClass("eccw-spinning");
            ECCWAdmin.showErrorToast("Unable to update exchange rate.", {
              linkText: "Troubleshoot",
              linkHref: "https://documentation.themewant.com/docs/easy-currency-switcher/",
            });
          },
        });
      });
    },

    currencyEditPanel: function () {
      var $panel      = $("#eccw-currency-edit-panel");
      var $overlay    = $("#eccw-edit-panel-overlay");
      var $currentRow = null;

      var positionLabels = {
        left:        "Left",
        right:       "Right",
        left_space:  "Left (space)",
        right_space: "Right (space)",
      };

      function openPanel($tr) {
        $currentRow = $tr;
        var code      = $tr.find(".easy-currency-dropdowneccw").val() || "";
        var $opt      = $tr.find(".easy-currency-dropdowneccw option:selected");
        var name      = $opt.length ? ($opt[0].getAttribute("data-name")   || code) : code;
        var nativeSym = $opt.length ? ($opt[0].getAttribute("data-symbol") || "")   : "";

        var savedSymbol    = $tr.find(".eccw-hidden-custom-symbol").val();
        var savedDecSep    = $tr.find(".eccw-hidden-decimal-sep").val();
        var savedThousSep  = $tr.find(".eccw-hidden-thousand-sep").val();

        $("#eccw-panel-title").text("Configure " + code + (name ? " — " + name : ""));
        $("#eccw-panel-custom-symbol").val(savedSymbol || nativeSym);
        $("#eccw-panel-symbol-position").val($tr.find(".eccw-hidden-symbol-position").val() || "left");
        $("#eccw-panel-decimal").val($tr.find(".eccw-hidden-decimal").val() || "2");
        $("#eccw-panel-decimal-sep").val(savedDecSep !== "" && savedDecSep != null ? savedDecSep : ".");
        $("#eccw-panel-thousand-sep").val(savedThousSep !== "" && savedThousSep != null ? savedThousSep : ",");
        $("#eccw-panel-extra-fee").val($tr.find(".eccw-hidden-extra-fee").val());
        $("#eccw-panel-extra-fee-type").val($tr.find(".eccw-hidden-extra-fee-type").val() || "fixed");
        $("#eccw-panel-rounding").val($tr.find(".eccw-hidden-rounding").val() || "disable");

        $overlay.fadeIn(150);
        $panel.addClass("eccw-panel-open");
      }

      function closePanel() {
        $panel.removeClass("eccw-panel-open");
        $overlay.fadeOut(150);
        $currentRow = null;
      }

      function applyPanel() {
        if (!$currentRow) return;

        var $row          = $currentRow;
        var currencyCode  = $row.find(".easy-currency-dropdowneccw").val() || "";
        var customSymbol  = $("#eccw-panel-custom-symbol").val();
        var symbolPos     = $("#eccw-panel-symbol-position").val();
        var decimal       = $("#eccw-panel-decimal").val();
        var decSep        = $("#eccw-panel-decimal-sep").val();
        var thousSep      = $("#eccw-panel-thousand-sep").val();
        var extraFee      = $("#eccw-panel-extra-fee").val();
        var extraFeeType  = $("#eccw-panel-extra-fee-type").val();
        var rounding      = $("#eccw-panel-rounding").val();

        $row.find(".eccw-hidden-custom-symbol").val(customSymbol);
        $row.find(".eccw-hidden-symbol-position").val(symbolPos);
        $row.find(".eccw-hidden-decimal").val(decimal);
        $row.find(".eccw-hidden-decimal-sep").val(decSep);
        $row.find(".eccw-hidden-thousand-sep").val(thousSep);
        $row.find(".eccw-hidden-extra-fee").val(extraFee);
        $row.find(".eccw-hidden-extra-fee-type").val(extraFeeType);
        $row.find(".eccw-hidden-rounding").val(rounding);

        var $opt      = $row.find(".easy-currency-dropdowneccw option:selected");
        var nativeSym = $opt.length ? ($opt[0].getAttribute("data-symbol") || "") : "";
        var display   = customSymbol || nativeSym;

        $row.find(".eccw-row-symbol").text(display);
        $row.find(".eccw-row-position").text(positionLabels[symbolPos] || symbolPos);

        var $applyBtn = $(".eccw-panel-apply");
        $applyBtn.prop("disabled", true);

        $.ajax({
          type: "POST",
          url: eccw_vars.ajaxurl,
          data: {
            action:             "eccw_save_currency_row",
            nonce:              eccw_vars.nonce,
            code:               currencyCode,
            custom_symbol:      customSymbol,
            symbol_position:    symbolPos,
            decimal:            decimal,
            decimal_separator:  decSep,
            thousand_separator: thousSep,
            extra_fee:          extraFee,
            extra_fee_type:     extraFeeType,
            rounding:           rounding,
          },
        })
          .done(function (response) {
            if (response && response.success) {
              closePanel();
              ECCWAdmin.showSuccess("Currency settings saved");
            } else {
              var msg = (response && response.data) ? response.data : "Save failed";
              ECCWAdmin.showError(msg);
            }
          })
          .fail(function () {
            ECCWAdmin.showError("Save failed. Please try again.");
          })
          .always(function () {
            $applyBtn.prop("disabled", false);
          });
      }

      $(document).on("click", ".eccw-edit-row", function () {
        openPanel($(this).closest("tr"));
      });

      $(document).on("click", ".eccw-edit-panel-close, .eccw-panel-cancel", function () {
        closePanel();
      });

      $overlay.on("click", function () {
        closePanel();
      });

      $(document).on("click", ".eccw-panel-apply", function () {
        applyPanel();
      });
    },

    /**
     * Live preview for the Display Side Switcher tab. Reads the current state
     * of the relevant inputs and rewrites the preview's classes / inline CSS /
     * dynamic <style> block in real time so the user sees the side switcher
     * react to every setting change before saving.
     */
    initSideSwitcherPreview: function () {
      var $preview = $("#eccw-side-switcher-preview");
      if (!$preview.length) return;

      var $card = $preview.closest(".eccw-side-switcher-preview-card");

      // The dynamic stylesheet has to live in <head> rather than inside the
      // card — woocommerce_admin_fields() pipes our HTML through
      // wp_kses_post(), which strips <style> tags entirely. Creating it here
      // sidesteps the kses filter and gives us a stable target to update.
      var $style = $("#eccw-side-switcher-preview-dynamic");
      if (!$style.length) {
        $style = $('<style id="eccw-side-switcher-preview-dynamic"></style>').appendTo("head");
      }

      function val(name, fallback) {
        var $input = $('[name="' + name + '"]');
        if (!$input.length) return fallback;
        // Switcher field renders <input type=hidden value="no"> + <input type=checkbox value="yes">.
        // Use the checkbox's checked state so we read "yes" only when actually checked.
        if ($input.length > 1 && $input.filter(':checkbox').length) {
          return $input.filter(':checkbox').is(':checked') ? 'yes' : 'no';
        }
        var v = $input.last().val();
        return (v === undefined || v === null || v === '') ? fallback : v;
      }

      function update() {
        var template    = val('design[switcher_sticky][template]', 'eccw_sticky_template_1');
        var position    = val('design[eccw_position_alignment_toggle]', 'right');
        var vertical    = parseInt(val('design[eccw_sticky_vertical]', 50), 10) || 0;
        var horizontal  = parseInt(val('design[eccw_sticky_horizontal]', 0), 10) || 0;
        var flagSize    = $.trim(val('design[switcher_sticky_option_flag][width]', '') || '');
        var showHide    = val('design[eccw_show_hide_side_currency]', 'yes');

        var flagShow    = val('design[eccw_sticky_flag_show_hide]', 'yes');
        var nameShow    = val('design[eccw_sticky_currency_name_show_hide]', 'no');
        var symbolShow  = val('design[eccw_sticky_ele_currency_symbol]', 'yes');
        var codeShow    = val('design[eccw_sticky_currency_code_show_hide]', 'yes');

        var bg          = val('design[sticky_option_color][background]', '#EFEFEF');
        var color       = val('design[sticky_option_color][color]', '#000');
        var hoverBg     = val('design[sticky_option_hover][background]', '#000');
        var hoverColor  = val('design[sticky_option_hover][color]', '#fff');
        var activeBg    = val('design[sticky_option_active][background]', '#000');
        var activeColor = val('design[sticky_option_active][color]', '#fff');

        // Show/hide whole switcher.
        $preview.attr('data-show-hide', showHide);

        // Template class (eccw_sticky_template_1 → eccw-sticky-template-1).
        var templateClass = String(template).replace(/_/g, '-');
        // Reset known template/position classes then re-apply the active ones.
        var classList = ($preview.attr('class') || '').split(/\s+/).filter(function (c) {
          return c && c.indexOf('eccw-sticky-template-') !== 0 && c.indexOf('eccw-position-') !== 0;
        });
        classList.push(templateClass);
        classList.push('eccw-position-' + position);
        $preview.attr('class', classList.join(' '));

        // Position offsets — release the unused side first so the switcher
        // animates cleanly from one edge to the other.
        if (position === 'left') {
          $preview.css({ left: horizontal + 'px', right: '', top: vertical + '%' });
        } else {
          $preview.css({ right: horizontal + 'px', left: '', top: vertical + '%' });
        }

        // Per-item flag size.
        if (flagSize) {
          $preview.find('img.flag').css('width', flagSize);
        } else {
          $preview.find('img.flag').css('width', '');
        }

        // Build dynamic stylesheet — hover/selected pseudo-class colors and
        // element visibility need to live in <style> rather than inline CSS.
        var hide = function (cond, sel) { return cond ? '#eccw-side-switcher-preview ' + sel + ' { display: none; }\n' : ''; };
        var css =
          '#eccw-side-switcher-preview .easy-currency-switcher-select.list li {\n' +
          '  background: ' + bg + ';\n' +
          '  color: '      + color + ';\n' +
          '}\n' +
          '#eccw-side-switcher-preview .easy-currency-switcher-select.list li:hover {\n' +
          '  background: ' + hoverBg + ';\n' +
          '  color: '      + hoverColor + ';\n' +
          '}\n' +
          '#eccw-side-switcher-preview .easy-currency-switcher-select.list li.selected {\n' +
          '  background: ' + activeBg + ';\n' +
          '  color: '      + activeColor + ';\n' +
          '}\n' +
          hide(flagShow !== 'yes' && flagShow !== '1', '.easy-currency-switcher-select.list li img.flag') +
          hide(nameShow !== 'yes' && nameShow !== '1', '.eccw-side-country-name') +
          hide(symbolShow !== 'yes' && symbolShow !== '1', '.eccw-side-symbol-code') +
          hide(codeShow !== 'yes' && codeShow !== '1', '.eccw-side-country-code');

        $style.html(css);
      }

      // Listen to every input that affects the preview. Range sliders fire
      // 'input' continuously, color/text fields fire 'input' on each keystroke,
      // checkboxes/radios fire 'change'. Cover all three.
      $(document).on(
        'input.eccwSidePreview change.eccwSidePreview',
        '[name^="design[eccw_show_hide_side_currency]"], ' +
        '[name="design[switcher_sticky][template]"], ' +
        '[name="design[eccw_position_alignment_toggle]"], ' +
        '[name="design[eccw_sticky_vertical]"], ' +
        '[name="design[eccw_sticky_horizontal]"], ' +
        '[name="design[eccw_sticky_horizontal_hover]"], ' +
        '[name="design[eccw_sticky_item_move_horizontal]"], ' +
        '[name^="design[eccw_sticky_flag_show_hide]"], ' +
        '[name^="design[eccw_sticky_currency_name_show_hide]"], ' +
        '[name^="design[eccw_sticky_ele_currency_symbol]"], ' +
        '[name^="design[eccw_sticky_currency_code_show_hide]"], ' +
        '[name="design[sticky_option_color][background]"], ' +
        '[name="design[sticky_option_color][color]"], ' +
        '[name="design[sticky_option_hover][background]"], ' +
        '[name="design[sticky_option_hover][color]"], ' +
        '[name="design[sticky_option_active][background]"], ' +
        '[name="design[sticky_option_active][color]"], ' +
        '[name="design[switcher_sticky_option_flag][width]"]',
        update
      );

      // Tabswitch (Switcher Position) is rendered as clickable divs that update
      // a hidden input — listen for those clicks too.
      $(document).on('click.eccwSidePreview', '.eccw-tab-toggle[data-input="design[eccw_position_alignment_toggle]"] .eccw-tab-option', function () {
        // Defer until the existing tabswitch handler updated the hidden input.
        setTimeout(update, 0);
      });

      // Sync once on load so the preview matches whatever's saved.
      update();
    },

  };

  ECCWAdmin.init();

  function bindSaveButtonEnable() {
    $(".eccw-style-modal-switcher-form").on(
      "input change",
      ":input",
      function () {
        $(
          ".eccw-style-modal-switcher-save-btn, .eccw-style-modal-switcher-save-closebtn"
        )
          .prop("disabled", false)
          .removeAttr("disabled");
      }
    );
  }

  bindSaveButtonEnable();

  $("#eccw-modal-overlay").on("click", function () {
    $("#eccw-modal-overlay, #eccw-shortcode-modal").fadeOut();
  });

  $(".eccw-sticky-select2").select2({
    placeholder: "Select pages",
    allowClear: true,
  });

  ECCWAdmin.initSwitcherToggle(
    "#tab_currency_switcher_sticky",
    "design[eccw_show_hide_side_currency]"
  );

  ECCWAdmin.initSwitcherToggle(
    "#tab_currency_options",
    "options[eccw_show_hide_single_product_location]"
  );


  $(document).ready(function ($) {
    if ($(".easy-currency-pro-feature").length > 0) {
      $(".easy-currency-pro-feature .eccw-searchable-country-select").prop(
        "disabled",
        true
      );

      $(".easy-currency-pro-feature .select-all-countries").prop(
        "disabled",
        true
      );
      $(".easy-currency-pro-feature .remove-all-countries").prop(
        "disabled",
        true
      );
      $(".easy-currency-pro-feature .apply-default-countries").prop(
        "disabled",
        true
      );

      $('.easy-currency-pro-feature').each(function(){
        
        $(this).find('input, select, textarea').prop('disabled', true);
        
      
        $(this).find('select').each(function(){
            if($(this).hasClass('select2-hidden-accessible')){
                $(this).select2('destroy'); 
                $(this).prop('disabled', true); 
            }
        });
    });

    }

    if ($(".eccw-ccpro-missing").length > 0) {
        $(".eccw-ccpro-missing")
          .find("input, select, textarea, button")
          .prop("disabled", true);
    }

  });

  $(document).ready(function($){
      $('.eccw-payment-method-select,.eccw-payment-wise-currency-set').select2({
          width: '60%',
          placeholder: function(){
              return $(this).data('placeholder');
          },
          allowClear: true
      });
  });

   $(document).ready(function($){
        var $checkbox = $('input[name="advanced_settings[eccw_auto_select_currency_by_country]"]');
        var $table = $('.eccw-geo-country-table-list.easy-currency-pro-feature');

        function easyCurrencytoggleTable() {
            if( $checkbox.is(':disabled') || !$checkbox.is(':checked') ) {
                $table.hide();
            } else {
                $table.show();
            }
        }

        easyCurrencytoggleTable();

        $checkbox.on('change', function(){
            easyCurrencytoggleTable();
        });
    });


})(jQuery);
