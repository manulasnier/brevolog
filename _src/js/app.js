// JS DE L'APPLICATION

import { popup, closePopup } from './_tools'

$(document).ready(function () {
    let detail = $('#detail')
    let apercu = detail.find('.apercu')

    // DÉTAIL D'UN EMAIL - le contenu n'est demandé à Brevo qu'à l'ouverture
    $('.js-detail').on('click', function () {
        detail.find('.js-detail-infos').html($(this).siblings('template').html())
        detail.find('.js-images').prop('hidden', false)
        apercu.attr('src', $(this).attr('data-contenu'))
        popup(detail)
    })

    $('.js-images').on('click', function () {
        apercu.attr('src', apercu.attr('src') + '&images=1')
        $(this).prop('hidden', true)
    })

    $('.close-popup').on('click', function () {
        closePopup($(this).closest('.popup'))
    })

    // RECHERCHE
    $('.js-searchbar').on('click', function () {
        $(this).find('input[type="search"]').trigger('focus')
    })

    $('.js-searchbar input').on('focus', function () {
        $(this).closest('.js-searchbar').addClass('focus')
    }).on('blur', function () {
        $(this).closest('.js-searchbar').removeClass('focus')
    })
})
