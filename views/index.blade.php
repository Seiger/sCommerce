@php
    use Seiger\sCommerce\Facades\sCommerce;
    $orderLabel = $get === 'order' && ($item->exists ?? false) && !isset($repeatSourceId)
        ? '#' . ($item->order_number ?? $item->id) : '';
    $managerTitle = trim($orderLabel . ' ' . __('sCommerce::global.title'));
    $sCommerceSignatureLogo = base64_encode(file_get_contents(EVO_CORE_PATH . 'vendor/seiger/scommerce/images/scommerce.svg'));
    $sCommerceStylesVersion = substr(md5_file(EVO_CORE_PATH . 'vendor/seiger/scommerce/css/scommerce.css'), 0, 12);
@endphp
@extends('manager::template.page')
@section('content')
    <style>
        .nice-select{-webkit-tap-highlight-color:rgba(0,0,0,0);background-color:#fff;border-radius:5px;border:solid 1px #e8e8e8;box-sizing:border-box;clear:both;cursor:pointer;display:block;float:left;font-family:inherit;font-size:14px;font-weight:normal;height:38px;line-height:25px;outline:none;padding-left:18px;padding-right:30px;position:relative;text-align:left !important;transition:all .2s ease-in-out;user-select:none;white-space:nowrap;width:auto}.nice-select:hover{border-color:#dbdbdb}.nice-select:active,.nice-select.open,.nice-select:focus{border-color:#999}.nice-select:after{border-bottom:2px solid #999;border-right:2px solid #999;content:"";display:block;height:5px;margin-top:-4px;pointer-events:none;position:absolute;right:12px;top:50%;transform-origin:66% 66%;transform:rotate(45deg);transition:all .15s ease-in-out;width:5px}.nice-select.open:after{transform:rotate(-135deg)}.nice-select.open .nice-select-dropdown{opacity:1;pointer-events:auto;transform:scale(1) translateY(0)}.nice-select.disabled{border-color:#ededed;color:#999;pointer-events:none}.nice-select.disabled:after{border-color:#ccc}.nice-select.wide{width:100%}.nice-select.wide .nice-select-dropdown{left:0 !important;right:0 !important}.nice-select.right{float:right}.nice-select.right .nice-select-dropdown{left:auto;right:0}.nice-select.small{font-size:12px;height:36px;line-height:34px}.nice-select.small:after{height:4px;width:4px}.nice-select.small .option{line-height:34px;min-height:34px}.nice-select .nice-select-dropdown{margin-top:4px;background-color:#fff;border-radius:5px;box-shadow:0 0 0 1px rgba(68,68,68,.11);pointer-events:none;position:absolute;top:100%;left:0;transform-origin:50% 0;transform:scale(0.75) translateY(19px);transition:all .2s cubic-bezier(0.5, 0, 0, 1.25),opacity .15s ease-out;z-index:9;opacity:0}.nice-select .list{border-radius:5px;box-sizing:border-box;overflow:hidden;padding:0;max-height:210px;overflow-y:auto}.nice-select .list:hover .option:not(:hover){background-color:rgba(0,0,0,0) !important}.nice-select .option{cursor:pointer;font-weight:400;line-height:40px;list-style:none;outline:none;padding-left:18px;padding-right:29px;text-align:left;transition:all .2s}.nice-select .option:hover,.nice-select .option.focus,.nice-select .option.selected.focus{background-color:#f6f6f6}.nice-select .option.selected{font-weight:bold}.nice-select .option.disabled{background-color:rgba(0,0,0,0);color:#999;cursor:default}.nice-select .extra{float:right}.nice-select .optgroup{font-weight:bold}.no-csspointerevents .nice-select .nice-select-dropdown{display:none}.no-csspointerevents .nice-select.open .nice-select-dropdown{display:block}.nice-select .list::-webkit-scrollbar{width:0}.nice-select .has-multiple{white-space:inherit;height:auto;padding:7px 12px;min-height:36px;line-height:22px}.nice-select .has-multiple span.current{border:1px solid #ccc;background:#eee;padding:0 10px;border-radius:3px;display:inline-block;line-height:24px;font-size:14px;margin-bottom:3px;margin-right:3px}.nice-select .has-multiple .multiple-options{display:block;line-height:24px;padding:0}.nice-select .nice-select-search-box{box-sizing:border-box;width:100%;padding:5px;pointer-events:none;border-radius:5px 5px 0 0}.nice-select .nice-select-search{box-sizing:border-box;background-color:#fff;border:1px solid #e8e8e8;border-radius:3px;color:#444;display:inline-block;vertical-align:middle;padding:7px 12px;margin:0 10px 0 0;width:100%;min-height:36px;line-height:22px;height:auto;outline:0 !important;font-size:14px}
    </style>
    {{-- Evolution takes the workspace tab title from the first h1 on each navigation. --}}
    <h1 hidden>{{$managerTitle}}</h1>
    <div id="mainloader"><div class="evo__logo">EVO</div></div>
    <div class="sectionBody scommerce-module-shell">
        <div class="tab-pane" id="resourcesPane">
            <script>tpResources = new WebFXTabPane(document.getElementById('resourcesPane'), false);</script>
            @foreach($tabs as $tab)
                @php($normalizedTab = sCommerce::normalizeTab($tab))
                @php($tabId = $normalizedTab['tabId'])
                @php($tabTpl = $normalizedTab['tabTpl'])
                @if($tab == 'content')
                    @foreach($sCommerceController->langList() as $idx => $lang)
                        <div class="tab-page content{{$lang}}Tab" id="content{{$lang}}Tab">
                            <h2 class="tab">
                                <a onclick="javascript:tabSave('&get={{$tabId}}&lang={{$lang}}{{$iUrl}}');" href="{!!$moduleUrl!!}&get={{$tabId}}&lang={{$lang}}{{$iUrl}}">
                                    <i class="fa fa-flag"></i>
                                    @lang('sCommerce::global.content')
                                    @if($lang != 'base')
                                        <span class="badge bg-seigerit">{{$lang}}</span>
                                    @endif
                                </a>
                            </h2>
                            <script>tpResources.addTabPage(document.getElementById('content{{$lang}}Tab'));</script>
                            @if($get == $tabId && $lang == request()->lang)
                                @include('sCommerce::'.$tabId.'Tab')
                                @php($get = 'content' . $lang)
                            @endif
                        </div>
                    @endforeach
                @else
                    @php($tabName = $tabId === 'order' && $orderLabel !== '' ? __('sCommerce::global.order') . ' ' . $orderLabel : null)
                    {!!sCommerce::tabRender($tabId, $tabTpl ?: ('sCommerce::'.$tabId.'Tab'), $sCommerceController->getData(), $tabName)!!}
                @endif
                @if(is_array($events = evo()->invokeEvent('sCommerceManagerAddTabEvent', ['currentTab' => $tabId, 'dataInput' => $sCommerceController->getData()])))
                    @foreach($events as $event){!!$event['view']!!}@endforeach
                @endif
            @endforeach
            <script>tpResources.setSelectedTab(@json($get . 'Tab'));</script>
        </div>
    </div>
    <aside class="scommerce-signature" data-scommerce-signature>
        <button class="scommerce-signature__toggle" type="button" aria-label="@lang('sCommerce::global.dashboard_documentation')" aria-expanded="false" data-scommerce-signature-toggle>
            <img class="scommerce-signature__logo" src="data:image/svg+xml;base64,{{$sCommerceSignatureLogo}}" alt="" aria-hidden="true">
        </button>
        <a class="scommerce-signature__link" href="https://seiger.github.io/sCommerce/getting-started/" target="_blank" rel="noopener noreferrer">
            <span>sCommerce</span>
            @svg('tabler-external-link', 'scommerce-signature__external')
        </a>
    </aside>
@endsection
@push('scripts.top')
    <link rel="shortcut icon" href="{{evo()->getConfig('site_url', '/')}}assets/site/scommerce.ico" type="image/x-icon">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet"/>
    <link href="https://cdn.jsdelivr.net/npm/nice-select2@2.2.0/dist/css/nice-select2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/nice-select2@2.2.0/dist/js/nice-select2.min.js"></script>
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.js"></script>
    @include('sCommerce::partials.style')
    <link href="{{asset('site/scommerce.css')}}?v={{$sCommerceStylesVersion}}" rel="stylesheet">
    <script>
        function evoRenderImageCheck(a) {
            var b = document.getElementById('image_for_' + a.target.id), c = new Image;
            a.target.value ? (c.src = "<?php echo evo()->getConfig('site_url')?>" + a.target.value, c.onerror = function () {
                b.style.backgroundImage = '', b.setAttribute('data-image', '');
            }, c.onload = function () {
                b.style.backgroundImage = 'url(\'' + this.src + '\')', b.setAttribute('data-image', this.src);
            }) : (b.style.backgroundImage = '', b.setAttribute('data-image', ''));
        }
    </script>
@endpush
@push('scripts.bot')
    {!!$editor!!}
    <link rel="stylesheet" href="//cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/css/alertify.min.css"/>
    <script src="https://cdn.jsdelivr.net/npm/alertifyjs@1.14.0/build/alertify.min.js"></script>
    <script src="media/script/jquery.quicksearch.js"></script>
    <script src="media/script/jquery.nucontextmenu.js"></script>
    <script src="media/script/bootstrap/js/bootstrap.min.js"></script>
    <script src="media/calendar/datepicker.js"></script>
    <script>
        $(document).ready(function () {
            $('.select2').select2();

            $('#confirmDelete').on('show.bs.modal', function (e) {
                $(this).find('#confirm-id').text($(e.relatedTarget).data('id'));
                $(this).find('#confirm-name').text($(e.relatedTarget).data('name'));
                $(this).find('.btn-ok').attr('href', $(e.relatedTarget).data('href'));
            });

            {{-- Duplicate item --}}
            $(document).on("click", "[data-duplicate]", function(e) {
                var _this = $(this);
                alertify.confirm(
                    "@lang('sCommerce::global.confirm_duplicate')",
                    "@lang('sCommerce::global.you_sure_duplicate') <b>"+_this.attr('data-name')+"</b> @lang('sCommerce::global.with_id') <b>"+_this.attr('data-duplicate')+"</b>",
                    function() {
                        submitManagerAction(_this.attr('data-href'));
                    },
                    function() {
                        alertify.error("@lang('global.cancel')");
                        document.querySelector('.ajs-ok').classList.remove('ajs-ok-info');
                    }
                ).set({
                    labels: {ok:"@lang('global.duplicate')", cancel:"@lang('global.cancel')"},
                    transition: 'zoom',
                    movable: false,
                    closableByDimmer: false,
                    pinnable: false
                });
                document.querySelector('.ajs-ok').classList.add('ajs-ok-info');
                return false;
            });

            {{-- Ordering --}}
            $('.sorting').on('click', function () {
                const urlParams = new URLSearchParams(window.location.search);
                urlParams.delete('_token');
                const order = $(this).attr('data-order');
                let direc = 'asc';
                if (urlParams.get('order') == order && urlParams.get('direc') == direc) {
                    direc = 'desc';
                }
                urlParams.set('get', @json($get));
                urlParams.set('order', order);
                urlParams.set('direc', direc);
                urlParams.delete('page');
                window.location.href = window.location.pathname + '?' + urlParams.toString();
            });

            {{-- Flash messages --}}
            @if (session()->has('success'))
                alertify.success("{{session('success')}}");
            @endif
            @if (session()->has('error'))
                alertify.error("{{session('error')}}");
            @endif
            @if (request()->query('payment_notice') === 'partial_use_record')
                alertify.error(@json(__('sCommerce::global.payment_partial_use_record')));
            @endif
            @php($quantityNotice = request()->query('quantity_notice'))
            @if (is_string($quantityNotice) && preg_match('/\A(measured_(quantity|settings)_[a-z_]+|measured_change_refused|measured_deposit_refused|order_stock_shortage)\z/', $quantityNotice) && __('sCommerce::global.' . $quantityNotice) !== 'sCommerce::global.' . $quantityNotice)
                alertify.error({!! json_encode(e(__('sCommerce::global.' . $quantityNotice, array_fill_keys(['min', 'max', 'step', 'decimals'], mb_substr(is_string(request()->query('notice_arg')) ? request()->query('notice_arg') : '', 0, 40))))) !!});
            @endif
        });

        {{-- Enable table sorting --}}
        evo.sortable('.sortable > tbody > tr', {complete:function(e){documentDirty=true}});
        evo.sortable('.sortable > div', {complete:function(e){documentDirty=true}});

        let niceSelect2 = document.querySelectorAll('.niceSelect2');
        niceSelect2?.forEach(select => {
            NiceSelect.bind(document.getElementById(select.id), {searchable: true});
        });

        {{-- Image preview --}}
        document.querySelectorAll("table img").forEach(function (img) {
            img.addEventListener("mouseenter", function () {
                var alt = img.getAttribute("alt");
                if (alt && alt.length > 0) {
                    var preview = document.getElementById("img-preview");
                    preview.setAttribute("src", alt);
                    preview.style.display = "block";
                }
            });

            img.addEventListener("mouseleave", function () {
                document.getElementById("img-preview").style.display = "none";
            });
        });

        {{-- Search form --}}
        const searchForm = document.querySelector('input[name="search"]');
        const submitForm = document.querySelector('.scom-submit-search');
        const clearFrom = document.querySelector('.scom-clear-search');
        searchForm?.addEventListener('keypress', (e) => {
            if (e.which == 13) {
                searchFormSend(searchForm.value);
            }
        });
        submitForm?.addEventListener('click', () => {
            searchFormSend(searchForm.value);
        });
        clearFrom?.addEventListener('click', () => {
            searchForm.value = "";
            searchFormSend(searchForm.value);
        });
        function searchFormSend(search) {
            const _url = window.location.pathname;
            const _get = new URLSearchParams(window.location.search);
            _get.delete('_token');
            _get.delete('search');
            if (search.length > 0) {
                _get.set('search', search);
            }
            window.location.href = _url+'?'+_get.toString();
        }

        {{-- Save tab content on the fly --}}
        const submitting = document.querySelectorAll('[data-target] a');
        for (let i = 0; i < submitting.length; i++) {
            oldClick = submitting[i].getAttribute('onclick');
            newClick = oldClick.replace('if (!window.__cfRLUnblockHandlers) return false; ', '');
            submitting[i].setAttribute('onclick', newClick + '; if(!window.__cfRLUnblockHandlers){return false;}');
        }

        const stabs = document.querySelectorAll('[data-target]');
        for (let j = 0; j < submitting.length; j++) {
            stabs[j].addEventListener("mouseenter", function(e) {
                if (documentDirty === true) {
                    for (let i = 0; i < submitting.length; i++) {
                        submitting[i].setAttribute('href', 'javascript:void(0);');
                    }
                }
            });
        }

        function tabSave(starget) {
            if (!document.form || !document.form.back) {
                return;
            }
            document.form.back.value = starget;
            saveForm('#form');
        }

        // Explicit manager mutations use POST; never put the CSRF token in the URL.
        function submitManagerAction(href) {
            const url = new URL(href, window.location.href);
            if (url.origin !== window.location.origin) return;
            url.searchParams.delete('_token');
            const form = document.createElement('form');
            form.method = 'post';
            form.action = url.href;
            const token = document.createElement('input');
            token.type = 'hidden';
            token.name = '_token';
            token.value = @json(csrf_token());
            form.append(token);
            document.body.append(form);
            form.submit();
        }

        {{-- Delete Item --}}
        document.addEventListener("click", function(e) {
            const target = e.target.closest("[data-delete]");
            if (!target) return;

            const name = target.getAttribute("data-name");
            const id = target.getAttribute("data-delete");
            const href = target.getAttribute("data-href");

            alertify
                .confirm(
                    "@lang('sCommerce::global.confirm_delete')",
                    "@lang('sCommerce::global.you_sure') <b>" + name + "</b> @lang('sCommerce::global.with_id') <b>" + id + "</b>",
                    function () {
                        submitManagerAction(href);
                    },
                    function () {
                        alertify.error("@lang('global.cancel')");
                    }
                )
                .set('labels', {ok:"@lang('global.delete')", cancel:"@lang('global.cancel')"})
                .set({transition:'zoom'});
            e.preventDefault();
        });

        {{-- Form Validation and Saving --}}
        function saveForm(selector) {
            var errors = 0;
            var messages = "";
            var validates = $(selector + " [data-validate]");
            validates.each(function (k, v) {
                var rule = $(v).attr("data-validate").split(":");
                switch (rule[0]) {
                    case "textNoEmpty": // Not an empty field
                        if ($(v).val().length < 1) {
                            messages = messages + $(v).parent().find(".error-text").text() + "<br/>";
                            $(v).parent().removeClass("is-valid").addClass("is-invalid");
                            errors = errors + 1;
                        } else {
                            $(v).parent().removeClass("is-invalid").addClass("is-valid");
                        }
                        break;
                    case "textMustContainDefault": // Must contain the value of the default language
                        var _default = $(v).parents('tbody').find('[name^="s_lang_default"]').val();
                        _index = $(v).val().indexOf(_default);
                        if (_index >= $(v).val().length || _index < 0 || isNaN(_index)) {
                            messages = messages + $(v).parent().find(".error-text").text() + "<br/>";
                            $(v).parent().removeClass("is-valid").addClass("is-invalid");
                            errors = errors + 1;
                        } else {
                            $(v).parent().removeClass("is-invalid").addClass("is-valid");
                        }
                        break;
                    case "textMustContainSiteLang": // Must contain site language list values
                        var _default = $(v).parents('tbody').find('[name^="s_lang_default"]').val();
                        var _config = $(v).parents('tbody').find('[name^="s_lang_config"]').val();
                        var _valid = 1;
                        _index = $(v).val().indexOf(_default);
                        $(v).val().forEach(function (val) {
                            if (_config.indexOf(val) < 0) {
                                return _valid = 0;
                            }
                        });
                        if (_index >= $(v).val().length || _index < 0 || isNaN(_index) || _valid < 1) {
                            messages = messages + $(v).parent().find(".error-text").text() + "<br/>";
                            $(v).parent().removeClass("is-valid").addClass("is-invalid");
                            errors = errors + 1;
                        } else {
                            $(v).parent().removeClass("is-invalid").addClass("is-valid");
                        }
                        break;
                }
            });
            if (errors == 0) {
                $(selector).submit();
            } else {
                $('.notifier').addClass("notifier-error");
                $('.notifier').fadeIn(500);
                $('.notifier').find('.notifier-txt').html(messages);
                setTimeout(function () {
                    $('.notifier').fadeOut(5000);
                }, 2000);
                setTimeout(function () {
                    $('.notifier').removeClass("notifier-error");
                }, 5000);
            }
        }

        var dpOffset = -10;
        var dpformat = 'YYYY-mm-dd hh:mm:00';
        var dpdayNames = @lang('global.dp_dayNames');
        var dpmonthNames = @lang('global.dp_monthNames');
        var dpstartDay = 1;
        var DatePickers = document.querySelectorAll('input.DatePicker');
        if (DatePickers) {
            for (var i = 0; i < DatePickers.length; i++) {
                let format = DatePickers[i].getAttribute("data-format");
                new DatePicker(DatePickers[i], {
                    yearOffset: dpOffset,
                    format: format !== null ? format : dpformat,
                    dayNames: dpdayNames,
                    monthNames: dpmonthNames,
                    startDay: dpstartDay
                });
            }
        }

        function changestate(el){if(parseInt(el.value)===1){el.value=0}else{el.value=1;}documentDirty=true}

        let allowParentSelection = false;
        function enableParentSelection(b) {
            let plock = document.getElementById('plock');
            if (b) {
                parent.tree.ca = "parent";
                plock.className = "fa fa-folder-open";
                allowParentSelection = true;
            } else {
                parent.tree.ca = "open";
                plock.className = "fa fa-folder";
                allowParentSelection = false;
            }
        }

        function setParent(pId, pName) {
            documentDirty = true;
            document.form.parent.value = pId;
            let elm = document.getElementById('parentName');
            if (elm) {
                elm.innerHTML = (pId + " (" + pName + ")");
            }
        }

        {{-- Dropdown --}}
        document.addEventListener("click", function (event) {
            const dropdowns = document.querySelectorAll('.dropdown');
            dropdowns.forEach(function(dropdown) {
                if (!dropdown.contains(event.target)) {
                    dropdown.classList.remove('active')
                } else {
                    dropdown.classList.toggle('active')
                }
            });
        });

        {{-- Cookies --}}
        let cookieName = 'scom_per_page';
        if (typeof window.cookieName !== 'undefined') {
            cookieName = window.cookieName;
        }
        const cookieItems = document.querySelectorAll('[data-items]');
        const actualCount = document.querySelector('[data-actual]');
        const cookieValue = document.cookie.split('; ').find(row => row.startsWith(cookieName + '='))?.split('=')[1];
        if (cookieValue !== undefined) {
            actualCount?.setAttribute('data-actual', cookieValue);
        } else {
            setCookie(cookieName, 50, 30)
        }

        {{-- Function to set a cookie --}}
        function setCookie(name, value, days) {
            var expires = "";
            if (days) {
                var date = new Date();
                date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                expires = "; expires=" + date.toUTCString();
            }
            document.cookie = name + "=" + value + expires + "; path=/";
        }
        function getCookie(name) {
            document.cookie
        }
        cookieItems?.forEach(cookieItem => {
            cookieItem.addEventListener('click', (e) => {
                let itemValue = cookieItem.getAttribute('data-items')
                setCookie(cookieName, itemValue, 30)
            })
        })
        document.title = @js($managerTitle . ' - ' . strip_tags(__('sCommerce::global.description')));
    </script>
    <script src="https://cdn.jsdelivr.net/npm/marked@12.0.0/marked.min.js"></script>
    <script>
        {{-- Configure marked.js for safe Markdown processing --}}
        if (typeof marked !== 'undefined') {
            marked.setOptions({
                breaks: false,      // Don't convert \n to <br> (we handle line breaks ourselves)
                gfm: true,          // GitHub Flavored Markdown
                sanitize: false,    // We'll handle sanitization ourselves
                smartLists: true,   // Smart list handling
                smartypants: false  // Disable smart quotes to avoid conflicts
            });
        }
    </script>
    <script>
        (() => {
            const signature = document.querySelector('[data-scommerce-signature]');
            const toggle = signature?.querySelector('[data-scommerce-signature-toggle]');
            if (!signature || !toggle) return;

            const setExpanded = (expanded) => {
                signature.classList.toggle('is-expanded', expanded);
                toggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            };

            toggle.addEventListener('click', () => {
                setExpanded(toggle.getAttribute('aria-expanded') !== 'true');
            });
            signature.addEventListener('keydown', (event) => {
                if (event.key === 'Escape') {
                    setExpanded(false);
                    toggle.focus();
                }
            });
            document.addEventListener('pointerdown', (event) => {
                if (!signature.contains(event.target)) setExpanded(false);
            });
        })();
    </script>
    <img src="{{asset('images/noimage.png')}}" id="img-preview" style="display: none;" class="post-thumbnail">
@endpush
