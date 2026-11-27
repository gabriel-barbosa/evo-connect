/**
 * EVO Connect – painel da aula: tabela de aplicação (linhas, total, ordem)
 * e seleção de materiais na biblioteca de mídia.
 */
jQuery(function ($) {
	'use strict';

	var $rows = $('#evo-tabela-rows');
	var tpl = $('#tmpl-evo-tabela-row').html();
	var counter = Date.now();

	function num(v) {
		v = String(v || '').trim().replace(/\s/g, '');
		if (v.indexOf(',') > -1) v = v.replace(/\./g, '').replace(',', '.');
		var n = parseFloat(v);
		return isFinite(n) ? n : 0;
	}

	function fmt(n) {
		return (Math.round(n * 100) / 100).toLocaleString('pt-BR', { maximumFractionDigits: 2 });
	}

	function updateTotal($tr) {
		var esq = num($tr.find('input[name$="[esq]"]').val());
		var dir = num($tr.find('input[name$="[dir]"]').val());
		var unit = $tr.find('select[name$="[unidade]"]').val();
		$tr.find('.evo-total').text(esq || dir ? fmt(esq + dir) + ' ' + unit : '–');
	}

	$rows.find('tr').each(function () { updateTotal($(this)); });

	$('#evo-tabela-add').on('click', function () {
		var $tr = $(tpl.replace(/__i__/g, 'n' + (counter++)));
		// Copia região e plano da última linha para agilizar o preenchimento.
		var $last = $rows.find('tr').last();
		if ($last.length) {
			['regiao', 'plano', 'unidade'].forEach(function (f) {
				$tr.find('select[name$="[' + f + ']"]').val($last.find('select[name$="[' + f + ']"]').val());
			});
		}
		$rows.append($tr);
		updateTotal($tr);
		$tr.find('select').first().trigger('focus');
	});

	$rows.on('click', '.evo-tabela-remove', function () {
		$(this).closest('tr').remove();
	});

	$rows.on('input change', 'input, select', function () {
		updateTotal($(this).closest('tr'));
	});

	if ($.fn.sortable) {
		$rows.sortable({ handle: '.evo-col-handle', axis: 'y' });
	}

	/* Materiais */
	var frame;
	$('#evo-materiais-add').on('click', function (e) {
		e.preventDefault();
		if (!frame) {
			frame = wp.media({ title: 'Selecionar materiais', button: { text: 'Adicionar' }, multiple: true });
			frame.on('select', function () {
				frame.state().get('selection').each(function (att) {
					var a = att.toJSON();
					if ($('#evo-materiais li[data-id="' + a.id + '"]').length) return;
					var $li = $('<li/>').attr('data-id', a.id).text((a.title || a.filename) + ' ');
					$li.append('<button type="button" class="button-link evo-material-remove">Remover</button>');
					$li.append($('<input type="hidden" name="evo_materiais[]"/>').val(a.id));
					$('#evo-materiais').append($li);
				});
			});
		}
		frame.open();
	});

	$('#evo-materiais').on('click', '.evo-material-remove', function () {
		$(this).closest('li').remove();
	});
});
