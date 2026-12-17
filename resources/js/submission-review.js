import * as pdfjsLib from 'pdfjs-dist';
import pdfWorkerUrl from 'pdfjs-dist/build/pdf.worker.min.mjs?url';

pdfjsLib.GlobalWorkerOptions.workerSrc = pdfWorkerUrl;

const root = document.querySelector('[data-submission-pdf-review]');

if (root) {
    const pageContainer = root.querySelector('[data-pdf-page-container]');
    const message = root.querySelector('[data-pdf-message]');
    const annotationList = root.querySelector('[data-annotation-list]');
    const currentPageLabel = root.querySelector('[data-current-page]');
    const totalPagesLabel = root.querySelector('[data-total-pages]');
    const previousPageButton = root.querySelector('[data-previous-page]');
    const nextPageButton = root.querySelector('[data-next-page]');
    const zoomOutButton = root.querySelector('[data-pdf-zoom-out]');
    const zoomInButton = root.querySelector('[data-pdf-zoom-in]');
    const fitPageButton = root.querySelector('[data-pdf-fit-page]');
    const zoomLevelLabel = root.querySelector('[data-pdf-zoom-level]');
    const annotationsInput = root.querySelector('[data-annotations-input]');
    const editable = root.dataset.editable === 'true';
    const annotationColor = root.querySelector('[data-annotation-color]');
    const clearAnnotationsButton = root.querySelector('[data-clear-annotations]');
    const reviewForm = document.querySelector('#assistant-review-form');
    let annotations = [];
    let pdfDocument;
    let currentPage = 1;
    let zoomLevel = 1;
    let focusedAnnotationIndex = null;
    let activeTool = 'pen';
    let renderGeneration = 0;
    let renderTask;
    let drawing;
    let resizeTimeout;

    const setMessage = (text, isError = false) => {
        message.textContent = text;
        message.hidden = text === '';
        message.classList.toggle('is-error', isError);
    };

    const clamp = (value) => Math.min(1, Math.max(0, Number(value) || 0));

    const updateZoomControls = () => {
        if (zoomLevelLabel) {
            zoomLevelLabel.textContent = zoomLevel === 1 ? 'Fit page' : `${Math.round(zoomLevel * 100)}%`;
        }

        if (zoomOutButton) {
            zoomOutButton.disabled = zoomLevel <= 0.5;
        }

        if (zoomInButton) {
            zoomInButton.disabled = zoomLevel >= 3;
        }

        fitPageButton?.setAttribute('aria-pressed', String(zoomLevel === 1));
    };

    const createSvgElement = (name, attributes = {}) => {
        const element = document.createElementNS('http://www.w3.org/2000/svg', name);

        Object.entries(attributes).forEach(([key, value]) => {
            element.setAttribute(key, String(value));
        });

        return element;
    };

    const selectedColor = () => annotationColor?.value ?? '#dc2626';

    const updateHiddenAnnotations = () => {
        if (annotationsInput) {
            annotationsInput.value = JSON.stringify(annotations);
        }
    };

    const renderAnnotations = (svg, width, height, pageNumber) => {
        annotations.forEach((annotation, index) => {
            if (Number(annotation.page) !== pageNumber) {
                return;
            }

            const group = createSvgElement('g');
            const isFocused = index === focusedAnnotationIndex;
            if (isFocused) {
                group.setAttribute('class', 'submission-pdf-annotation-selected');
            }

            const title = createSvgElement('title');
            title.textContent = `Mark ${index + 1}: ${annotation.note || 'Correction detail required'}`;
            group.append(title);
            const appendMark = (mark) => {
                if (isFocused) {
                    const highlight = mark.cloneNode();
                    highlight.setAttribute('stroke', '#f59e0b');
                    highlight.setAttribute('stroke-width', String(Math.max(8, width / 100)));
                    highlight.setAttribute('stroke-dasharray', '6 5');
                    highlight.setAttribute('stroke-linecap', 'round');
                    highlight.setAttribute('stroke-linejoin', 'round');
                    group.append(highlight);
                }

                group.append(mark);
            };

            if (annotation.type === 'pen' && Array.isArray(annotation.points)) {
                const points = annotation.points
                    .map((point) => `${clamp(point.x) * width},${clamp(point.y) * height}`)
                    .join(' ');
                appendMark(createSvgElement('polyline', {
                    points,
                    fill: 'none',
                    stroke: annotation.color,
                    'stroke-width': Math.max(3, width / 220),
                    'stroke-linecap': 'round',
                    'stroke-linejoin': 'round',
                }));
            } else if (annotation.type === 'circle') {
                const radius = Math.max(1, clamp(annotation.radius) * Math.min(width, height));
                appendMark(createSvgElement('circle', {
                    cx: clamp(annotation.x) * width,
                    cy: clamp(annotation.y) * height,
                    r: radius,
                    fill: 'none',
                    stroke: annotation.color,
                    'stroke-width': Math.max(3, width / 220),
                }));
            } else if (annotation.type === 'note') {
                const x = clamp(annotation.x) * width;
                const y = clamp(annotation.y) * height;
                const radius = Math.max(11, width / 55);

                if (isFocused) {
                    group.append(createSvgElement('circle', {
                        cx: x,
                        cy: y,
                        r: radius + 6,
                        fill: 'none',
                        stroke: '#f59e0b',
                        'stroke-width': Math.max(4, width / 180),
                        'stroke-dasharray': '5 3',
                    }));
                }

                group.append(createSvgElement('circle', {
                    cx: x,
                    cy: y,
                    r: radius,
                    fill: annotation.color,
                    stroke: '#ffffff',
                    'stroke-width': Math.max(2, width / 500),
                }));
                const label = createSvgElement('text', {
                    x,
                    y: y + radius * 0.34,
                    fill: '#ffffff',
                    'font-size': radius,
                    'font-weight': '700',
                    'text-anchor': 'middle',
                });
                label.textContent = String(index + 1);
                group.append(label);
            }

            svg.append(group);
        });
    };

    const getAnnotationFocusPoint = (annotation) => {
        if (annotation.type === 'pen' && Array.isArray(annotation.points) && annotation.points.length > 0) {
            const points = annotation.points.map((point) => ({
                x: clamp(point.x),
                y: clamp(point.y),
            }));
            const bounds = points.reduce((currentBounds, point) => ({
                minX: Math.min(currentBounds.minX, point.x),
                minY: Math.min(currentBounds.minY, point.y),
                maxX: Math.max(currentBounds.maxX, point.x),
                maxY: Math.max(currentBounds.maxY, point.y),
            }), { minX: 1, minY: 1, maxX: 0, maxY: 0 });

            return {
                x: (bounds.minX + bounds.maxX) / 2,
                y: (bounds.minY + bounds.maxY) / 2,
            };
        }

        return {
            x: clamp(annotation.x),
            y: clamp(annotation.y),
        };
    };

    const updateSelectedAnnotationItems = () => {
        annotationList.querySelectorAll('.submission-annotation-item').forEach((item, index) => {
            const isSelected = index === focusedAnnotationIndex;
            item.classList.toggle('is-selected', isSelected);
            item.querySelector('[data-annotation-location]')?.setAttribute('aria-pressed', String(isSelected));
        });
    };

    const renderAnnotationList = () => {
        annotationList.replaceChildren();

        if (annotations.length === 0) {
            const emptyMessage = document.createElement('p');
            emptyMessage.className = 'text-secondary mb-0';
            emptyMessage.textContent = editable
                ? 'No marks yet. Choose a tool and draw or click on the PDF.'
                : 'No correction marks have been recorded for this version.';
            annotationList.append(emptyMessage);
            updateHiddenAnnotations();

            return;
        }

        const heading = document.createElement('h3');
        heading.className = 'h6 mb-2';
        heading.textContent = 'Correction details by mark';
        annotationList.append(heading);

        annotations.forEach((annotation, index) => {
            const item = document.createElement('article');
            item.className = 'submission-annotation-item';
            item.classList.toggle('is-selected', index === focusedAnnotationIndex);

            const headingRow = document.createElement('div');
            headingRow.className = 'submission-annotation-item-heading';

            const marker = document.createElement('span');
            marker.className = 'submission-annotation-marker';
            marker.style.backgroundColor = annotation.color;
            marker.textContent = String(index + 1);

            const location = document.createElement('button');
            location.className = 'btn btn-link btn-sm p-0';
            location.type = 'button';
            location.dataset.annotationLocation = '';
            const annotationType = annotation.type.charAt(0).toUpperCase() + annotation.type.slice(1);
            location.textContent = `${annotationType} ${index + 1} · Page ${annotation.page}`;
            location.setAttribute('aria-label', `Jump to correction ${index + 1} on page ${annotation.page}`);
            location.setAttribute('aria-pressed', String(index === focusedAnnotationIndex));
            location.addEventListener('click', () => {
                focusedAnnotationIndex = index;
                currentPage = Number(annotation.page);
                zoomLevel = Math.max(zoomLevel, 1.5);
                updateZoomControls();
                updateSelectedAnnotationItems();
                pageContainer.scrollIntoView({ behavior: 'smooth', block: 'center' });
                renderPage();
            });

            headingRow.append(marker, location);

            if (editable) {
                const removeButton = document.createElement('button');
                removeButton.className = 'btn btn-outline-danger btn-sm';
                removeButton.type = 'button';
                removeButton.textContent = 'Remove';
                removeButton.setAttribute('aria-label', `Remove mark ${index + 1}`);
                removeButton.addEventListener('click', () => {
                    annotations.splice(index, 1);
                    if (focusedAnnotationIndex === index) {
                        focusedAnnotationIndex = null;
                    } else if (focusedAnnotationIndex !== null && focusedAnnotationIndex > index) {
                        focusedAnnotationIndex -= 1;
                    }

                    renderAnnotationList();
                    renderPage();
                });
                headingRow.append(removeButton);
            }

            item.append(headingRow);

            if (editable) {
                const note = document.createElement('textarea');
                note.className = 'form-control';
                note.rows = 2;
                note.maxLength = 1000;
                note.required = true;
                note.value = annotation.note ?? '';
                note.setAttribute('aria-label', `Correction detail for mark ${index + 1}`);
                note.placeholder = 'Describe what is incorrect and how it should be corrected.';
                note.addEventListener('input', () => {
                    annotation.note = note.value;
                    updateHiddenAnnotations();
                });
                item.append(note);
            } else {
                const note = document.createElement('p');
                note.className = 'mb-0';
                note.textContent = annotation.note || 'No correction detail provided.';
                item.append(note);
            }

            annotationList.append(item);
        });

        updateHiddenAnnotations();
    };

    const pointFromEvent = (event, svg) => {
        const bounds = svg.getBoundingClientRect();

        return {
            x: clamp((event.clientX - bounds.left) / bounds.width),
            y: clamp((event.clientY - bounds.top) / bounds.height),
        };
    };

    const scrollToAnnotation = (svg, annotation) => {
        const point = getAnnotationFocusPoint(annotation);
        const svgBounds = svg.getBoundingClientRect();
        const containerBounds = pageContainer.getBoundingClientRect();
        const targetX = pageContainer.scrollLeft
            + svgBounds.left
            - containerBounds.left
            - pageContainer.clientLeft
            + point.x * svgBounds.width;
        const targetY = pageContainer.scrollTop
            + svgBounds.top
            - containerBounds.top
            - pageContainer.clientTop
            + point.y * svgBounds.height;

        pageContainer.scrollTo({
            left: targetX - pageContainer.clientWidth / 2,
            top: targetY - pageContainer.clientHeight / 2,
            behavior: 'smooth',
        });
    };

    const pushAnnotation = (annotation) => {
        if (annotations.length >= 40) {
            setMessage('You can add up to 40 marks per review.', true);

            return;
        }

        annotations.push(annotation);
        setMessage('');
        renderAnnotationList();
        renderPage();

        requestAnimationFrame(() => {
            const notes = annotationList.querySelectorAll('textarea');
            notes[notes.length - 1]?.focus();
        });
    };

    const addPointerEvents = (svg, width, height) => {
        if (!editable) {
            return;
        }

        svg.classList.add('submission-pdf-annotation-layer-editable');

        const updateDrawingPreview = (point) => {
            drawing.preview?.remove();

            if (drawing.type === 'pen') {
                drawing.points.push(point);
                drawing.preview = createSvgElement('polyline', {
                    points: drawing.points
                        .map((entry) => `${entry.x * width},${entry.y * height}`)
                        .join(' '),
                    fill: 'none',
                    stroke: drawing.color,
                    'stroke-width': Math.max(3, width / 220),
                    'stroke-linecap': 'round',
                    'stroke-linejoin': 'round',
                });
            } else {
                const dx = (point.x - drawing.start.x) * width;
                const dy = (point.y - drawing.start.y) * height;
                const radius = Math.hypot(dx, dy) / 2;
                const centerX = ((point.x + drawing.start.x) / 2) * width;
                const centerY = ((point.y + drawing.start.y) / 2) * height;

                drawing.radius = radius / Math.min(width, height);
                drawing.center = {
                    x: centerX / width,
                    y: centerY / height,
                };
                drawing.preview = createSvgElement('circle', {
                    cx: centerX,
                    cy: centerY,
                    r: radius,
                    fill: 'none',
                    stroke: drawing.color,
                    'stroke-width': Math.max(3, width / 220),
                });
            }

            svg.append(drawing.preview);
        };

        svg.addEventListener('pointerdown', (event) => {
            if (event.button !== 0 || !activeTool) {
                return;
            }

            event.preventDefault();
            const point = pointFromEvent(event, svg);

            if (activeTool === 'note') {
                pushAnnotation({
                    type: 'note',
                    page: currentPage,
                    color: selectedColor(),
                    note: '',
                    x: point.x,
                    y: point.y,
                });

                return;
            }

            drawing = {
                type: activeTool,
                page: currentPage,
                color: selectedColor(),
                start: point,
                points: [point],
                radius: 0,
                center: point,
                preview: null,
            };
            svg.setPointerCapture(event.pointerId);
        });

        svg.addEventListener('pointermove', (event) => {
            if (drawing) {
                updateDrawingPreview(pointFromEvent(event, svg));
            }
        });

        const finishDrawing = () => {
            if (!drawing) {
                return;
            }

            const completedDrawing = drawing;
            drawing = null;
            completedDrawing.preview?.remove();

            if (completedDrawing.type === 'circle' && completedDrawing.radius > 0.004) {
                pushAnnotation({
                    type: 'circle',
                    page: completedDrawing.page,
                    color: completedDrawing.color,
                    note: '',
                    x: completedDrawing.center.x,
                    y: completedDrawing.center.y,
                    radius: completedDrawing.radius,
                });
            } else if (completedDrawing.type === 'pen' && completedDrawing.points.length > 1) {
                pushAnnotation({
                    type: 'pen',
                    page: completedDrawing.page,
                    color: completedDrawing.color,
                    note: '',
                    points: completedDrawing.points,
                });
            } else {
                renderPage();
            }
        };

        svg.addEventListener('pointerup', finishDrawing);
        svg.addEventListener('pointercancel', finishDrawing);
    };

    async function renderPage() {
        if (!pdfDocument || !pageContainer) {
            return;
        }

        const generation = ++renderGeneration;

        if (renderTask) {
            renderTask.cancel();
            renderTask = null;
        }

        currentPage = Math.max(1, Math.min(currentPage, pdfDocument.numPages));
        currentPageLabel.textContent = String(currentPage);
        previousPageButton.disabled = currentPage <= 1;
        nextPageButton.disabled = currentPage >= pdfDocument.numPages;
        totalPagesLabel.textContent = String(pdfDocument.numPages);
        setMessage('Rendering page…');

        try {
            const page = await pdfDocument.getPage(currentPage);

            if (generation !== renderGeneration) {
                return;
            }

            const baseViewport = page.getViewport({ scale: 1 });
            const pageContainerStyles = window.getComputedStyle(pageContainer);
            const horizontalPadding = parseFloat(pageContainerStyles.paddingLeft) + parseFloat(pageContainerStyles.paddingRight);
            const verticalPadding = parseFloat(pageContainerStyles.paddingTop) + parseFloat(pageContainerStyles.paddingBottom);
            const availableWidth = Math.max(160, pageContainer.clientWidth - horizontalPadding);
            const availableHeight = Math.max(160, pageContainer.clientHeight - verticalPadding);
            const fitScale = Math.min(
                availableWidth / baseViewport.width,
                availableHeight / baseViewport.height,
            );
            const scale = Math.min(3, Math.max(0.1, fitScale * zoomLevel));
            const viewport = page.getViewport({ scale });
            const pixelRatio = Math.min(window.devicePixelRatio || 1, 2);
            const canvas = document.createElement('canvas');
            canvas.className = 'submission-pdf-canvas';
            canvas.width = Math.floor(viewport.width * pixelRatio);
            canvas.height = Math.floor(viewport.height * pixelRatio);
            canvas.style.width = `${viewport.width}px`;
            canvas.style.height = `${viewport.height}px`;
            canvas.setAttribute('aria-label', `PDF page ${currentPage}`);

            const pageWrapper = document.createElement('div');
            pageWrapper.className = 'submission-pdf-page';
            pageWrapper.append(canvas);

            const svg = createSvgElement('svg', {
                class: 'submission-pdf-annotation-layer',
                viewBox: `0 0 ${viewport.width} ${viewport.height}`,
                role: 'img',
                'aria-label': `Annotations on PDF page ${currentPage}`,
            });
            pageWrapper.append(svg);
            pageContainer.replaceChildren(pageWrapper);

            const canvasContext = canvas.getContext('2d');

            if (!canvasContext) {
                throw new Error('The browser could not create a PDF rendering surface.');
            }

            renderTask = page.render({
                canvasContext,
                viewport,
                transform: pixelRatio === 1 ? null : [pixelRatio, 0, 0, pixelRatio, 0, 0],
            });
            await renderTask.promise;

            if (generation !== renderGeneration) {
                return;
            }

            renderAnnotations(svg, viewport.width, viewport.height, currentPage);
            addPointerEvents(svg, viewport.width, viewport.height);
            const focusedAnnotation = annotations[focusedAnnotationIndex];
            if (focusedAnnotation && Number(focusedAnnotation.page) === currentPage) {
                scrollToAnnotation(svg, focusedAnnotation);
            }

            setMessage('');
        } catch (error) {
            if (error?.name === 'RenderingCancelledException') {
                return;
            }

            setMessage('This PDF page could not be displayed. Try downloading the original PDF.', true);
            console.error('PDF page rendering failed.', error);
        }
    }

    root.querySelectorAll('[data-annotation-tool]').forEach((button) => {
        button.addEventListener('click', () => {
            activeTool = button.dataset.annotationTool;
            root.querySelectorAll('[data-annotation-tool]').forEach((toolButton) => {
                const isActive = toolButton === button;
                toolButton.classList.toggle('active', isActive);
                toolButton.setAttribute('aria-pressed', String(isActive));
            });
        });
    });

    previousPageButton?.addEventListener('click', () => {
        focusedAnnotationIndex = null;
        updateSelectedAnnotationItems();
        currentPage -= 1;
        renderPage();
    });

    nextPageButton?.addEventListener('click', () => {
        focusedAnnotationIndex = null;
        updateSelectedAnnotationItems();
        currentPage += 1;
        renderPage();
    });

    zoomOutButton?.addEventListener('click', () => {
        zoomLevel = Math.max(0.5, Math.round((zoomLevel - 0.25) * 100) / 100);
        updateZoomControls();
        renderPage();
    });

    zoomInButton?.addEventListener('click', () => {
        zoomLevel = Math.min(3, Math.round((zoomLevel + 0.25) * 100) / 100);
        updateZoomControls();
        renderPage();
    });

    fitPageButton?.addEventListener('click', () => {
        zoomLevel = 1;
        focusedAnnotationIndex = null;
        updateSelectedAnnotationItems();
        updateZoomControls();
        renderPage();
    });

    clearAnnotationsButton?.addEventListener('click', () => {
        if (annotations.length > 0 && window.confirm('Remove all marks from this review?')) {
            annotations = [];
            focusedAnnotationIndex = null;
            renderAnnotationList();
            renderPage();
        }
    });

    reviewForm?.addEventListener('submit', (event) => {
        updateHiddenAnnotations();
        const incompleteIndex = annotations.findIndex((annotation) => !annotation.note?.trim());

        if (incompleteIndex !== -1) {
            event.preventDefault();
            setMessage('Add a correction detail to every mark before saving the review.', true);
            annotationList.querySelectorAll('textarea')[incompleteIndex]?.focus();
        }
    });

    let initialAnnotations = [];

    try {
        const parsedAnnotations = JSON.parse(root.dataset.initialAnnotations || '[]');
        initialAnnotations = Array.isArray(parsedAnnotations) ? parsedAnnotations : [];
    } catch (error) {
        setMessage('Saved correction marks could not be loaded. Reload the page before reviewing.', true);
        console.error('Saved correction annotations are invalid.', error);
    }

    annotations = initialAnnotations;
    renderAnnotationList();
    updateZoomControls();

    pdfjsLib.getDocument({
        url: root.dataset.pdfUrl,
        withCredentials: true,
    }).promise.then((document) => {
        pdfDocument = document;
        setMessage('');
        renderPage();
    }).catch((error) => {
        setMessage('The private PDF could not be loaded. Try refreshing or downloading the original.', true);
        console.error('PDF preview loading failed.', error);
    });

    window.addEventListener('resize', () => {
        window.clearTimeout(resizeTimeout);
        resizeTimeout = window.setTimeout(renderPage, 150);
    });
}
