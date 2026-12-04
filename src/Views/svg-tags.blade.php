<script type="text/javascript">
    // ApexCharts draws axis labels as SVG text, which can't show HTML.
    // This turns the allowed tags like <b> in them into SVG styles.
    window.apexChartsSvgTags = window.apexChartsSvgTags || (function () {
        var tags = {!! json_encode(array_values($tags)) !!};
        var styles = {
            b: ['font-weight', 'bold'],
            strong: ['font-weight', 'bold'],
            i: ['font-style', 'italic'],
            em: ['font-style', 'italic'],
            u: ['text-decoration', 'underline'],
            small: ['font-size', '80%'],
            sub: ['baseline-shift', 'sub'],
            sup: ['baseline-shift', 'super']
        };
        var pattern = new RegExp('<(/?)(' + tags.join('|') + ')>', 'gi');

        var convert = function (node) {
            var text = node.nodeValue;

            pattern.lastIndex = 0;

            if (! text || ! pattern.test(text)) {
                return;
            }

            pattern.lastIndex = 0;

            // Hover titles can only show plain text
            if (node.parentNode.nodeName.toLowerCase() === 'title') {
                node.nodeValue = text.replace(pattern, '');

                return;
            }

            var fragment = document.createDocumentFragment();
            var open = [];
            var last = 0;
            var match;

            var add = function (part) {
                if (! part) {
                    return;
                }

                var span = document.createElementNS('http://www.w3.org/2000/svg', 'tspan');

                open.forEach(function (tag) {
                    if (styles[tag]) {
                        span.setAttribute(styles[tag][0], styles[tag][1]);
                    }
                });

                span.textContent = part;

                fragment.appendChild(span);
            };

            while ((match = pattern.exec(text)) !== null) {
                add(text.slice(last, match.index));

                last = pattern.lastIndex;

                var tag = match[2].toLowerCase();

                if (tag === 'br') {
                    add(' ');
                } else if (match[1]) {
                    var index = open.lastIndexOf(tag);

                    if (index !== -1) {
                        open.splice(index, 1);
                    }
                } else {
                    open.push(tag);
                }
            }

            add(text.slice(last));

            node.parentNode.replaceChild(fragment, node);
        };

        var scan = function (element) {
            var walker = document.createTreeWalker(element, NodeFilter.SHOW_TEXT, null);
            var nodes = [];

            while (walker.nextNode()) {
                var parent = walker.currentNode.parentNode;

                if (parent && parent.closest && parent.closest('svg')) {
                    nodes.push(walker.currentNode);
                }
            }

            nodes.forEach(convert);
        };

        return function (element) {
            if (! element || ! tags.length) {
                return;
            }

            scan(element);

            // Labels are drawn again on resize, zoom or update
            new MutationObserver(function () {
                scan(element);
            }).observe(element, { childList: true, subtree: true, characterData: true });
        };
    })();
</script>
