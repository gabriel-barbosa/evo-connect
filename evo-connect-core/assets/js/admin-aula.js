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
		var unica = $tr.find('[data-evo-unica]').prop('checked');
		var dir = unica ? 0 : num($tr.find('input[name$="[dir]"]').val());
		var unit = $tr.find('select[name$="[unidade]"]').val();
		$tr.find('.evo-total').text(esq || dir ? fmt(esq + dir) + ' ' + unit : '–');
	}

	$rows.find('tr').each(function () { updateTotal($(this)); });

	/* Colunas opcionais: plano e diluição. */
	var $table = $('#evo-tabela-grid');
	$('[data-evo-col]').on('change', function () {
		$table.toggleClass('no-' + $(this).data('evo-col'), !this.checked);
	});
	// Produto EvoSculpt liga a coluna de diluição.
	$rows.on('change', '[data-evo-produto]', function () {
		var name = $(this).find('option:selected').text().toLowerCase();
		var $dil = $('[data-evo-col="diluicao"]');
		if (name.indexOf('sculpt') > -1 && !$dil.prop('checked')) {
			$dil.prop('checked', true).trigger('change');
			$(this).closest('tr').find('input[name$="[diluicao]"]').trigger('focus');
		}
	});

	$('#evo-tabela-add').on('click', function () {
		var $tr = $(tpl.replace(/__i__/g, 'n' + (counter++)));
		// Copia produto, unidade, plano e diluição da última linha para agilizar.
		var $last = $rows.find('tr').last();
		if ($last.length) {
			['produto', 'unidade'].forEach(function (f) {
				$tr.find('select[name$="[' + f + ']"]').val($last.find('select[name$="[' + f + ']"]').val());
			});
			$tr.find('input[name$="[plano]"]').val($last.find('input[name$="[plano]"]').val());
			$tr.find('input[name$="[diluicao]"]').val($last.find('input[name$="[diluicao]"]').val());
		}
		$rows.append($tr);
		updateTotal($tr);
		$tr.find('input[name$="[regiao]"]').trigger('focus');
	});

	$rows.on('click', '.evo-tabela-remove', function () {
		$(this).closest('tr').remove();
	});

	// Região sem lado: uma quantidade só.
	$rows.on('change', '[data-evo-unica]', function () {
		var $tr = $(this).closest('tr');
		$tr.toggleClass('is-unica', this.checked);
		$tr.find('[data-evo-qtd]').trigger('focus');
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

	/* Chart do procedimento */
	var chartFrame;
	var $chart = $('[data-evo-chart]');
	$chart.on('click', '[data-evo-chart-pick]', function (e) {
		e.preventDefault();
		if (!chartFrame) {
			chartFrame = wp.media({ title: 'Chart do procedimento', button: { text: 'Usar imagem' }, library: { type: 'image' }, multiple: false });
			chartFrame.on('select', function () {
				var a = chartFrame.state().get('selection').first().toJSON();
				var url = a.sizes && a.sizes.medium ? a.sizes.medium.url : a.url;
				$chart.find('input').val(a.id);
				$chart.find('img').attr('src', url).prop('hidden', false);
				$chart.find('[data-evo-chart-remove]').prop('hidden', false);
				$chart.find('[data-evo-chart-pick]').text('Trocar imagem');
			});
		}
		chartFrame.open();
	});
	$chart.on('click', '[data-evo-chart-remove]', function (e) {
		e.preventDefault();
		$chart.find('input').val('');
		$chart.find('img').prop('hidden', true);
		$(this).prop('hidden', true);
		$chart.find('[data-evo-chart-pick]').text('Escolher imagem');
	});

	/* Passo a passo: etapas */
	var $etapas = $('#evo-etapas');
	var etapaTpl = $('#tmpl-evo-etapa').html();
	$('#evo-etapa-add').on('click', function () {
		var $e = $(etapaTpl.replace(/__e__/g, 'n' + (counter++)));
		$etapas.append($e);
		$e.find('input[type=text]').trigger('focus');
	});
	$etapas.on('click', '.evo-etapa-remove', function () {
		$(this).closest('.evo-etapa').remove();
	});
	if ($.fn.sortable) {
		$etapas.sortable({ handle: '.evo-col-handle', axis: 'y' });
	}
	if (!$etapas.children().length && etapaTpl) {
		$('#evo-etapa-add').trigger('click');
		$etapas.find('input[type=text]').trigger('blur');
	}
});
