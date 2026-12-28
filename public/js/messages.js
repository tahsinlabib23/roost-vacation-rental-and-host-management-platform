const messagesApp = document.querySelector('[data-messages-app]');

if (messagesApp) {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const currentUserId = Number(messagesApp.dataset.userId);
    const activeConversationId = Number(messagesApp.dataset.conversationId || 0);
    const inboxUrl = messagesApp.dataset.inboxUrl;
    const itemsUrl = messagesApp.dataset.itemsUrl;
    const readUrl = messagesApp.dataset.readUrl;
    const history = messagesApp.querySelector('[data-message-history]');
    const inboxList = messagesApp.querySelector('[data-conversation-list]');
    const inboxTotal = messagesApp.querySelector('[data-conversation-total]');
    const loadingState = messagesApp.querySelector('[data-messages-loading]');
    const failureState = messagesApp.querySelector('[data-messages-failure]');
    const newMessagesButton = messagesApp.querySelector('[data-new-messages]');
    const readForm = messagesApp.querySelector('[data-read-form]');
    const editForm = messagesApp.querySelector('[data-message-edit-form]');
    const editBody = editForm?.querySelector('[name="body"]');
    const editStatus = messagesApp.querySelector('[data-edit-status]');
    const deleteDialog = messagesApp.querySelector('[data-delete-message-dialog]');
    const deleteStatus = messagesApp.querySelector('[data-delete-status]');
    const composer = messagesApp.querySelector('.message-composer');
    let editingRow = null;
    let deletingRow = null;
    let mutationInFlight = false;
    const renderedMessageIds = new Set(
        [...messagesApp.querySelectorAll('[data-message-id]')]
            .map((node) => Number(node.dataset.messageId))
            .filter(Number.isFinite),
    );

    let pollingTimer = null;
    let pollingController = null;
    let pollingGeneration = 0;
    let pollingDelay = 3000;
    let lastReadThroughId = 0;
    let readRequestInFlight = false;
    let visibilityFrame = null;

    const newestRenderedId = () => renderedMessageIds.size > 0
        ? Math.max(...renderedMessageIds)
        : 0;

    const freshUuid = () => {
        if (window.crypto?.randomUUID) return window.crypto.randomUUID();

        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (character) => {
            const random = Math.floor(Math.random() * 16);
            const value = character === 'x' ? random : (random & 0x3) | 0x8;
            return value.toString(16);
        });
    };

    const errorMessageForStatus = (status, payload = {}) => {
        if (status === 401) return 'Your session has expired. Sign in again to continue.';
        if (status === 419) return 'This page has expired. Refresh it before sending again.';
        if (status === 403) return 'You no longer have access to this conversation.';
        if (status === 404) return 'This message or conversation is no longer available. Refresh the page.';
        if (status === 429) return 'Too many requests. Wait a moment and try again.';
        if (status === 422 && payload.errors) {
            return Object.values(payload.errors).flat().join(' ');
        }
        if (status === 409) return payload.message || 'This draft conflicts with an earlier send. Create a new draft and try again.';

        return payload.message || 'Something went wrong. Please try again.';
    };

    const fetchJson = async (url, options = {}) => {
        const response = await fetch(url, {
            credentials: 'same-origin',
            ...options,
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                ...(options.headers || {}),
            },
        });
        let payload = {};

        try {
            payload = await response.json();
        } catch {
            payload = {};
        }

        if (!response.ok) {
            if (response.status === 410 && payload.code === 'conversation_unavailable') {
                window.clearTimeout(pollingTimer);
                pollingController?.abort();
                pollingGeneration++;
                window.location.replace(payload.redirect_url);
            }
            const error = new Error(errorMessageForStatus(response.status, payload));
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return payload;
    };

    const isNearBottom = () => {
        if (!history) return true;

        return history.scrollHeight - history.scrollTop - history.clientHeight < 110;
    };

    const scrollToBottom = (behavior = 'smooth') => {
        if (!history) return;

        history.scrollTo({ top: history.scrollHeight, behavior });
        if (newMessagesButton) newMessagesButton.hidden = true;
    };

    const formatTime = (isoValue) => {
        const value = new Date(isoValue);

        if (Number.isNaN(value.getTime())) return '';

        return new Intl.DateTimeFormat(undefined, {
            month: 'short',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
        }).format(value);
    };

    const createMessageNode = (message) => {
        const article = document.createElement('article');
        article.className = `message-row ${message.is_mine ? 'is-mine' : 'is-theirs'}`;
        article.dataset.messageId = String(message.id);
        article.dataset.messageDirection = message.is_mine ? 'outgoing' : 'incoming';
        article.dataset.updateUrl = message.update_url || '';
        article.dataset.deleteUrl = message.delete_url || '';
        article.classList.toggle('is-deleted', Boolean(message.deleted_at));

        const bubble = document.createElement('div');
        bubble.className = 'message-bubble';

        const body = document.createElement('p');
        body.dataset.messageBody = '';
        body.textContent = message.body;

        const footer = document.createElement('footer');
        const time = document.createElement('time');
        time.dateTime = message.created_at;
        time.textContent = formatTime(message.created_at);
        footer.append(time);

        const edited = document.createElement('span');
        edited.dataset.messageEdited = '';
        edited.textContent = 'Edited';
        edited.hidden = !message.edited_at || Boolean(message.deleted_at);
        footer.append(edited);

        if (message.is_mine) {
            const receipt = document.createElement('span');
            receipt.dataset.messageReceipt = '';
            receipt.textContent = 'Read';
            receipt.hidden = !message.read_at || Boolean(message.deleted_at);
            footer.append(receipt);
        }

        bubble.append(body, footer);
        article.append(bubble);

        if (message.is_mine && !message.deleted_at) {
            const template = messagesApp.querySelector('[data-message-actions-template]');
            if (template) {
                article.append(template.content.cloneNode(true));
                article.querySelector('[data-message-actions]').hidden = false;
            }
        }

        return article;
    };

    const closeEditor = () => {
        const previousRow = editingRow;
        editingRow = null;
        if (editForm) editForm.hidden = true;
        if (composer) composer.hidden = false;
        previousRow?.querySelector('[data-message-actions] summary')?.focus();
    };

    const applyMessageUpdate = (message) => {
        const row = history?.querySelector(`[data-message-id="${Number(message.id)}"]`);
        if (!row) return;
        row.querySelector('[data-message-body]').textContent = message.body;
        row.dataset.updateUrl = message.update_url || '';
        row.dataset.deleteUrl = message.delete_url || '';
        row.classList.toggle('is-deleted', Boolean(message.deleted_at));
        const edited = row.querySelector('[data-message-edited]');
        if (edited) edited.hidden = !message.edited_at || Boolean(message.deleted_at);
        if (message.deleted_at) {
            row.querySelector('[data-message-actions]')?.remove();
            const receipt = row.querySelector('[data-message-receipt]');
            if (receipt) receipt.hidden = true;
            if (editingRow === row) closeEditor();
        }
    };

    const appendMessage = (message, forceScroll = false) => {
        if (!history || renderedMessageIds.has(Number(message.id))) return false;

        const shouldFollow = forceScroll || isNearBottom();
        history.append(createMessageNode(message));
        renderedMessageIds.add(Number(message.id));

        if (shouldFollow) {
            scrollToBottom(forceScroll ? 'smooth' : 'auto');
        } else if (newMessagesButton) {
            newMessagesButton.hidden = false;
        }

        scheduleVisibleReadCheck();

        return true;
    };

    const updateReadReceipts = (throughId) => {
        const watermark = Number(throughId || 0);

        messagesApp.querySelectorAll('[data-message-direction="outgoing"][data-message-id]').forEach((row) => {
            const receipt = row.querySelector('[data-message-receipt]');
            if (receipt) receipt.hidden = row.classList.contains('is-deleted') || Number(row.dataset.messageId) > watermark;
        });
    };

    const createConversationNode = (conversation) => {
        const link = document.createElement('a');
        link.className = 'conversation-list-item';
        link.href = conversation.url;
        link.dataset.conversationId = String(conversation.id);

        const avatar = document.createElement('span');
        avatar.className = 'avatar';
        avatar.setAttribute('aria-hidden', 'true');
        avatar.textContent = conversation.counterpart.name.slice(0, 1);

        const preview = document.createElement('span');
        preview.className = 'conversation-preview';
        const topline = document.createElement('span');
        topline.className = 'conversation-preview-topline';
        const name = document.createElement('strong');
        name.dataset.conversationName = '';
        const latest = document.createElement('span');
        latest.dataset.conversationPreview = '';

        topline.append(name);
        preview.append(topline, latest);
        link.append(avatar, preview);

        return link;
    };

    const updateConversationNode = (node, conversation) => {
        node.href = conversation.url;
        node.classList.toggle('is-selected', Number(conversation.id) === activeConversationId);
        if (Number(conversation.id) === activeConversationId) {
            node.setAttribute('aria-current', 'page');
        } else {
            node.removeAttribute('aria-current');
        }

        const avatar = node.querySelector('.avatar');
        const name = node.querySelector('[data-conversation-name]');
        const preview = node.querySelector('[data-conversation-preview]');
        const topline = node.querySelector('.conversation-preview-topline');
        let unread = node.querySelector('[data-conversation-unread]');

        if (avatar) avatar.textContent = conversation.counterpart.name.slice(0, 1);
        if (name) name.textContent = conversation.counterpart.name;
        if (preview) preview.textContent = conversation.latest_message?.body || 'Conversation started';

        if (conversation.unread_count > 0) {
            if (!unread && topline) {
                unread = document.createElement('span');
                unread.className = 'conversation-unread';
                unread.dataset.conversationUnread = '';
                topline.append(unread);
            }
            if (unread) unread.textContent = String(conversation.unread_count);
        } else {
            unread?.remove();
        }
    };

    const reconcileInbox = (payload) => {
        if (!inboxList || !Array.isArray(payload.data)) return;

        const emptyState = inboxList.parentElement?.querySelector('.messages-empty-state');
        if (payload.data.length > 0) emptyState?.remove();
        if (inboxTotal && payload.meta) inboxTotal.textContent = String(payload.meta.total);

        const currentIds = new Set(payload.data.map((conversation) => String(conversation.id)));
        inboxList.querySelectorAll('[data-conversation-id]').forEach((node) => {
            if (!currentIds.has(node.dataset.conversationId)) node.remove();
        });
        if (payload.meta?.total === 0 && !emptyState) {
            const empty = document.createElement('div');
            empty.className = 'messages-empty-state';
            const heading = document.createElement('h3');
            heading.textContent = 'No conversations yet';
            const description = document.createElement('p');
            description.textContent = 'Your conversations will appear here.';
            empty.append(heading, description);
            inboxList.before(empty);
        }

        payload.data.forEach((conversation) => {
            let node = inboxList.querySelector(`[data-conversation-id="${conversation.id}"]`);
            if (!node) {
                node = createConversationNode(conversation);
            }
            updateConversationNode(node, conversation);
            inboxList.append(node);
        });
    };

    const pollInbox = async (signal) => {
        if (!inboxUrl) return;
        const payload = await fetchJson(inboxUrl, { signal });
        reconcileInbox(payload);
    };

    const pollMessages = async (signal) => {
        if (!itemsUrl || !history) return;

        let cursor = newestRenderedId();
        const ids = [...renderedMessageIds];
        // Sync every loaded message in bounded batches, including older pages.
        for (let offset = 0; offset < Math.max(ids.length, 1); offset += 100) {
            let hasMore;
            let syncIds = ids.slice(offset, offset + 100);
            do {
                const url = new URL(itemsUrl, window.location.origin);
                url.searchParams.set('after_id', String(cursor));
                syncIds.forEach((id) => url.searchParams.append('sync_ids[]', String(id)));
                const payload = await fetchJson(url, { signal });
                if (signal.aborted) return;
                payload.data.forEach((message) => appendMessage(message));
                (payload.updates || []).forEach(applyMessageUpdate);
                updateReadReceipts(payload.partner_read_through_id);
                hasMore = Boolean(payload.has_more);
                cursor = Number(payload.after_id || cursor);
                syncIds = [];
            } while (hasMore && !signal.aborted);
        }
    };

    const showPollingFailure = (error) => {
        if (!failureState || error.name === 'AbortError') return;
        failureState.textContent = error.message;
        failureState.hidden = false;
    };

    const schedulePoll = (delay = pollingDelay) => {
        window.clearTimeout(pollingTimer);
        if (document.hidden) return;
        pollingTimer = window.setTimeout(runPollingCycle, delay);
    };

    const runPollingCycle = async () => {
        if (document.hidden || mutationInFlight) return;

        pollingController?.abort();
        pollingController = new AbortController();
        const generation = ++pollingGeneration;

        try {
            await Promise.all([
                pollInbox(pollingController.signal),
                pollMessages(pollingController.signal),
            ]);
            if (generation !== pollingGeneration) return;
            pollingDelay = 3000;
            if (failureState) failureState.hidden = true;
        } catch (error) {
            if (generation !== pollingGeneration || error.name === 'AbortError') return;
            showPollingFailure(error);
            pollingDelay = [401, 403, 419].includes(error.status)
                ? 30000
                : Math.min(Math.max(pollingDelay * 2, 6000), 30000);
        } finally {
            if (generation === pollingGeneration) {
                if (loadingState) loadingState.hidden = true;
                schedulePoll();
            }
        }
    };

    const mutateMessage = async (url, method, data = null) => {
        if (mutationInFlight) return null;
        mutationInFlight = true;
        window.clearTimeout(pollingTimer);
        pollingController?.abort();
        pollingGeneration++;
        try {
            const payload = await fetchJson(url, {
                method,
                headers: { 'Content-Type': 'application/json' },
                body: data === null ? undefined : JSON.stringify(data),
            });
            applyMessageUpdate(payload.message);
            return payload;
        } finally {
            mutationInFlight = false;
            schedulePoll(0);
        }
    };

    messagesApp.querySelectorAll('[data-message-actions]').forEach((actions) => {
        if (!actions.closest('template')) actions.hidden = false;
    });

    history?.addEventListener('toggle', (event) => {
        const opened = event.target;
        if (!opened.matches('[data-message-actions]') || !opened.open) return;
        history.querySelectorAll('[data-message-actions][open]').forEach((actions) => {
            if (actions !== opened) actions.open = false;
        });
    }, true);

    document.addEventListener('click', (event) => {
        history?.querySelectorAll('[data-message-actions][open]').forEach((actions) => {
            if (!actions.contains(event.target)) actions.open = false;
        });
    });

    history?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-message-action]');
        if (!button || mutationInFlight) return;
        const row = button.closest('[data-message-id]');
        if (!row || row.dataset.messageDirection !== 'outgoing' || row.classList.contains('is-deleted')) return;
        row.querySelector('[data-message-actions]').open = false;
        if (button.dataset.messageAction === 'edit' && editForm) {
            if (!row.dataset.updateUrl) return;
            if (editingRow && editingRow !== row && editBody.value !== editingRow.querySelector('[data-message-body]').textContent
                && !window.confirm('Discard your unsaved message changes?')) return;
            editingRow = row;
            editBody.value = row.querySelector('[data-message-body]').textContent;
            editForm.hidden = false;
            composer.hidden = true;
            editStatus.hidden = true;
            editBody.focus();
        } else if (button.dataset.messageAction === 'delete' && row.dataset.deleteUrl && deleteDialog) {
            deletingRow = row;
            deleteStatus.hidden = true;
            deleteDialog.showModal();
        }
    });

    messagesApp.querySelector('[data-cancel-edit]')?.addEventListener('click', () => {
        if (!mutationInFlight) closeEditor();
    });
    editForm?.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !mutationInFlight) closeEditor();
    });
    editForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!editingRow || mutationInFlight) return;
        const button = editForm.querySelector('[type="submit"]');
        const row = editingRow;
        button.disabled = true;
        editBody.disabled = true;
        editStatus.hidden = true;
        try {
            await mutateMessage(row.dataset.updateUrl, 'PATCH', { body: editBody.value });
            closeEditor();
        } catch (error) {
            editStatus.textContent = error.message;
            editStatus.hidden = false;
        } finally {
            button.disabled = false;
            editBody.disabled = false;
            if (!editForm.hidden) editBody.focus();
        }
    });

    messagesApp.querySelector('[data-cancel-delete]')?.addEventListener('click', () => {
        if (!mutationInFlight) deleteDialog.close();
    });
    deleteDialog?.addEventListener('cancel', (event) => {
        if (mutationInFlight) event.preventDefault();
    });
    deleteDialog?.addEventListener('close', () => {
        deletingRow?.querySelector('[data-message-actions] summary')?.focus();
        deletingRow = null;
    });
    messagesApp.querySelector('[data-confirm-delete]')?.addEventListener('click', async (event) => {
        if (!deletingRow || mutationInFlight) return;
        const button = event.currentTarget;
        button.disabled = true;
        deleteStatus.hidden = true;
        try {
            await mutateMessage(deletingRow.dataset.deleteUrl, 'DELETE');
            deleteDialog.close();
        } catch (error) {
            deleteStatus.textContent = error.message;
            deleteStatus.hidden = false;
        } finally {
            button.disabled = false;
        }
    });

    const submitMessageForm = async (form) => {
        const submitButton = form.querySelector('[type="submit"]');
        const body = form.querySelector('[name="body"]');
        const uuid = form.querySelector('[name="client_message_id"]');
        const status = form.querySelector('[data-form-status]');
        const formData = new FormData(form);

        submitButton.disabled = true;
        if (status) {
            status.textContent = 'Sending…';
            status.classList.remove('is-error');
            status.hidden = false;
        }

        try {
            const payload = await fetchJson(form.action, {
                method: form.method || 'POST',
                body: formData,
            });

            if (form.hasAttribute('data-start-conversation')) {
                window.location.assign(payload.conversation.url);
                return;
            }

            appendMessage(payload.message, true);
            if (body) body.value = '';
            if (uuid) uuid.value = freshUuid();
            if (status) {
                status.textContent = 'Message sent.';
                status.classList.remove('is-error');
            }
            await pollInbox(new AbortController().signal);
        } catch (error) {
            if (status) {
                status.textContent = error.message;
                status.classList.add('is-error');
                status.hidden = false;
            }
            body?.focus();
        } finally {
            submitButton.disabled = false;
        }
    };

    messagesApp.querySelectorAll('[data-message-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            submitMessageForm(form);
        });
    });

    const loadOlderLink = messagesApp.querySelector('[data-load-older]');
    loadOlderLink?.addEventListener('click', async (event) => {
        event.preventDefault();
        if (!history) return;

        const previousHeight = history.scrollHeight;
        loadOlderLink.setAttribute('aria-disabled', 'true');
        loadOlderLink.textContent = 'Loading older messages…';

        try {
            const payload = await fetchJson(loadOlderLink.href);
            const fragment = document.createDocumentFragment();

            payload.data.forEach((message) => {
                if (renderedMessageIds.has(Number(message.id))) return;
                renderedMessageIds.add(Number(message.id));
                fragment.append(createMessageNode(message));
            });

            const firstMessage = history.querySelector('[data-message-id]');
            history.insertBefore(fragment, firstMessage);
            history.scrollTop += history.scrollHeight - previousHeight;
            updateReadReceipts(payload.partner_read_through_id);

            if (payload.has_more && payload.before_id) {
                const url = new URL(itemsUrl, window.location.origin);
                url.searchParams.set('before_id', String(payload.before_id));
                loadOlderLink.href = url.toString();
                loadOlderLink.textContent = 'Load older messages';
                loadOlderLink.removeAttribute('aria-disabled');
            } else {
                loadOlderLink.remove();
            }
        } catch (error) {
            loadOlderLink.textContent = error.message;
            loadOlderLink.removeAttribute('aria-disabled');
        }
    });

    newMessagesButton?.addEventListener('click', () => scrollToBottom());
    history?.addEventListener('scroll', () => {
        if (isNearBottom() && newMessagesButton) newMessagesButton.hidden = true;
        scheduleVisibleReadCheck();
    }, { passive: true });

    const highestVisibleIncomingId = () => {
        if (!history || document.hidden) return 0;

        const historyRect = history.getBoundingClientRect();
        const visibleTop = Math.max(historyRect.top, 0);
        const visibleBottom = Math.min(historyRect.bottom, window.innerHeight);
        let highest = 0;

        history.querySelectorAll('[data-message-direction="incoming"][data-message-id]').forEach((row) => {
            const rect = row.getBoundingClientRect();
            if (rect.bottom > visibleTop && rect.top < visibleBottom) {
                highest = Math.max(highest, Number(row.dataset.messageId));
            }
        });

        return highest;
    };

    async function markVisibleMessagesRead() {
        if (!readUrl || readRequestInFlight || document.hidden) return;
        const throughMessageId = highestVisibleIncomingId();
        if (throughMessageId <= lastReadThroughId) return;

        readRequestInFlight = true;
        const requestedId = throughMessageId;

        try {
            const formData = new FormData();
            formData.set('through_message_id', String(requestedId));
            await fetchJson(readUrl, { method: 'POST', body: formData });
            lastReadThroughId = Math.max(lastReadThroughId, requestedId);
            await pollInbox(new AbortController().signal);
        } catch (error) {
            showPollingFailure(error);
        } finally {
            readRequestInFlight = false;
        }
    }

    function scheduleVisibleReadCheck() {
        window.cancelAnimationFrame(visibilityFrame);
        visibilityFrame = window.requestAnimationFrame(markVisibleMessagesRead);
    }

    if (readForm) readForm.hidden = true;
    window.addEventListener('scroll', scheduleVisibleReadCheck, { passive: true });
    window.addEventListener('resize', scheduleVisibleReadCheck, { passive: true });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            window.clearTimeout(pollingTimer);
            pollingController?.abort();
            pollingGeneration++;
        } else {
            pollingDelay = 3000;
            scheduleVisibleReadCheck();
            runPollingCycle();
        }
    });

    window.addEventListener('pagehide', () => {
        window.clearTimeout(pollingTimer);
        pollingController?.abort();
        pollingGeneration++;
    });

    if (history) scrollToBottom('auto');
    scheduleVisibleReadCheck();
    runPollingCycle();
}
