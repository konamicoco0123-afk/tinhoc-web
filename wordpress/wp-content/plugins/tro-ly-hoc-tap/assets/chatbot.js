(function () {
	'use strict';

	var data = window.TinhocFAQ;
	if (!data || !Array.isArray(data.faqs)) {
		return;
	}

	function normalize(value) {
		return value
			.toLocaleLowerCase('vi')
			.normalize('NFD')
			.replace(/[\u0300-\u036f]/g, '')
			.replace(/đ/g, 'd')
			.replace(/[^a-z0-9\s]/g, ' ')
			.replace(/\s+/g, ' ')
			.trim();
	}

	function createElement(tag, className, text) {
		var element = document.createElement(tag);
		if (className) {
			element.className = className;
		}
		if (typeof text === 'string') {
			element.textContent = text;
		}
		return element;
	}

	function init() {
		var root = createElement('div', 'thfaq');
		var launcher = createElement('button', 'thfaq__launcher', 'Hỏi nhanh');
		launcher.type = 'button';
		launcher.setAttribute('aria-expanded', 'false');
		launcher.setAttribute('aria-controls', 'thfaq-panel');
		launcher.setAttribute('aria-label', data.label);

		var panel = createElement('section', 'thfaq__panel');
		panel.id = 'thfaq-panel';
		panel.setAttribute('aria-label', data.title);
		panel.hidden = true;

		var header = createElement('div', 'thfaq__header');
		var heading = createElement('h2', 'thfaq__title', data.title);
		var close = createElement('button', 'thfaq__close', '×');
		close.type = 'button';
		close.setAttribute('aria-label', 'Đóng trợ lý học tập');
		header.appendChild(heading);
		header.appendChild(close);

		var messages = createElement('div', 'thfaq__messages');
		messages.setAttribute('role', 'log');
		messages.setAttribute('aria-live', 'polite');
		messages.setAttribute('aria-relevant', 'additions');

		var suggestions = createElement('div', 'thfaq__suggestions');
		suggestions.setAttribute('aria-label', 'Câu hỏi gợi ý');

		var form = createElement('form', 'thfaq__form');
		var input = createElement('input', 'thfaq__input');
		input.type = 'text';
		input.name = 'question';
		input.maxLength = 300;
		input.autocomplete = 'off';
		input.placeholder = data.placeholder;
		input.setAttribute('aria-label', 'Nhập câu hỏi');
		input.required = true;
		var send = createElement('button', 'thfaq__send', data.send);
		send.type = 'submit';
		form.appendChild(input);
		form.appendChild(send);

		var note = createElement('p', 'thfaq__note', data.note);
		panel.appendChild(header);
		panel.appendChild(messages);
		panel.appendChild(suggestions);
		panel.appendChild(form);
		panel.appendChild(note);
		root.appendChild(panel);
		root.appendChild(launcher);
		document.body.appendChild(root);

		function addMessage(text, kind, links) {
			var message = createElement('div', 'thfaq__message thfaq__message--' + kind);
			message.appendChild(createElement('p', '', text));

			if (Array.isArray(links) && links.length) {
				var linkList = createElement('div', 'thfaq__links');
				links.forEach(function (item) {
					if (!item || !item.url || !item.label) {
						return;
					}
					var link = createElement('a', 'thfaq__link', item.label);
					link.href = item.url;
					linkList.appendChild(link);
				});
				if (linkList.childNodes.length) {
					message.appendChild(linkList);
				}
			}

			messages.appendChild(message);
			messages.scrollTop = messages.scrollHeight;
			return message;
		}

		function findAnswer(question) {
			var normalizedQuestion = normalize(question);
			var bestMatch = null;
			var bestScore = 0;

			for (var i = 0; i < data.faqs.length; i++) {
				if (normalize(data.faqs[i].question) === normalizedQuestion) {
					return data.faqs[i];
				}
			}

			data.faqs.forEach(function (faq) {
				(faq.keywords || []).forEach(function (keyword) {
					var normalizedKeyword = normalize(keyword);
					if (normalizedKeyword && normalizedQuestion.indexOf(normalizedKeyword) !== -1) {
						var score = normalizedKeyword.length;
						if (score > bestScore) {
							bestMatch = faq;
							bestScore = score;
						}
					}
				});
			});

			return bestMatch;
		}

		function askOnline(question) {
			var body = new URLSearchParams();
			body.set('action', 'tinhoc_chatbot_ask');
			body.set('nonce', data.ai_nonce);
			body.set('question', question);

			return fetch(data.ajax_url, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
				},
				credentials: 'same-origin',
				body: body.toString()
			}).then(function (response) {
				return response.json();
			}).then(function (result) {
				if (!result || result.success !== true || !result.data || !result.data.answer) {
					throw new Error(result && result.data && result.data.message
						? result.data.message
						: data.fallback);
				}
				return result.data.answer;
			});
		}

		function answerQuestion(question) {
			var cleanQuestion = question.trim();
			if (!cleanQuestion) {
				return;
			}

			addMessage(cleanQuestion, 'user');
			var answer = findAnswer(cleanQuestion);
			if (answer) {
				addMessage(answer.answer, 'bot', answer.links);
			} else if (data.ai_enabled) {
				var loading = addMessage(data.ai_loading, 'bot');
				send.disabled = true;
				input.disabled = true;
				askOnline(cleanQuestion).then(function (aiAnswer) {
					loading.remove();
					addMessage(aiAnswer, 'bot');
				}).catch(function (error) {
					loading.remove();
					addMessage(error.message || data.fallback, 'bot', data.fallback_links);
				}).finally(function () {
					send.disabled = false;
					input.disabled = false;
					input.focus();
				});
			} else {
				addMessage(data.fallback, 'bot', data.fallback_links);
			}
		}

		data.faqs.slice(0, 6).forEach(function (faq) {
			var suggestion = createElement('button', 'thfaq__suggestion', faq.question);
			suggestion.type = 'button';
			suggestion.addEventListener('click', function () {
				answerQuestion(faq.question);
			});
			suggestions.appendChild(suggestion);
		});

		addMessage(data.greeting, 'bot');
		launcher.addEventListener('click', function () {
			panel.hidden = !panel.hidden;
			launcher.setAttribute('aria-expanded', panel.hidden ? 'false' : 'true');
			if (!panel.hidden) {
				input.focus();
			}
		});
		close.addEventListener('click', function () {
			panel.hidden = true;
			launcher.setAttribute('aria-expanded', 'false');
			launcher.focus();
		});
		form.addEventListener('submit', function (event) {
			event.preventDefault();
			answerQuestion(input.value);
			input.value = '';
			input.focus();
		});
		panel.addEventListener('keydown', function (event) {
			if ('Escape' === event.key) {
				panel.hidden = true;
				launcher.setAttribute('aria-expanded', 'false');
				launcher.focus();
			}
		});
	}

	if ('loading' === document.readyState) {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
