$(function () {
  'use strict';

  var FOTOS = window.PET_FOTOS || {};

  var ORDEM_GALERIA = ['thor', 'mel', 'bidu', 'luna'];

  function preencher($alvo, id, emoji) {
    var foto = FOTOS[id];
    if (!foto) { $alvo.text(emoji || ''); return; }

    var $img = $('<img>')
      .attr({ src: foto.src, alt: foto.alt, loading: 'lazy', decoding: 'async' })
      .css('object-position', foto.pos || 'center');

    $img.on('error', function () {
      $alvo.removeClass('com-foto').attr('aria-hidden', 'true').text(emoji || '');
    });

    $alvo.addClass('com-foto').removeAttr('aria-hidden').empty().append($img);
  }

  window.PetFotos = { preencher: preencher };

  $('#lista-pets .card').each(function () {
    var $pic = $(this).find('.pic');
    preencher($pic, $(this).data('id'), $pic.text());
  });

  $('#carrossel .slide .foto').each(function (i) {
    if (ORDEM_GALERIA[i]) { preencher($(this), ORDEM_GALERIA[i], $(this).text()); }
  });
});
