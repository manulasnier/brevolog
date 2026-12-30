// JS DE L'APPLICATION

$(document).ready(function () {
    let detail = $('#detail')
    let ligne = null

    // Un iframe neuf à chaque chargement : changer son src ajouterait une page à l'historique
    function charger(url) {
        let apercu = detail.find('.apercu')
        apercu.replaceWith(apercu.clone().attr('src', url))
    }

    function deselectionner() {
        if (!ligne) return
        ligne.removeClass('active').find('.js-detail').attr('aria-expanded', 'false')
        ligne = null
    }

    function fermer() {
        if (!ligne) return
        // Le focus ne revient à la ligne que s'il était dans le panneau
        if (detail[0].contains(document.activeElement)) ligne.find('.js-detail')[0].focus({ preventScroll: true })
        deselectionner()
        detail.removeClass('open')
    }

    // DÉTAIL D'UN EMAIL - le contenu n'est demandé à Brevo qu'à l'ouverture
    $('.js-ligne').on('click', function () {
        // Sélectionner du texte dans la ligne n'ouvre pas le détail
        if (window.getSelection().toString() !== '') return

        if (ligne && ligne[0] === this) {
            fermer()
            return
        }

        deselectionner()
        ligne = $(this).addClass('active')

        let bouton = ligne.find('.js-detail').attr('aria-expanded', 'true')
        detail.find('.js-detail-infos').html(bouton.siblings('template').html())
        detail.find('.js-images').prop('hidden', false)
        detail.find('.detail-content').scrollTop(0)
        charger(bouton.attr('data-contenu'))
        detail.addClass('open')
        detail[0].focus({ preventScroll: true })
    })

    $('.js-images').on('click', function () {
        charger(detail.find('.apercu').attr('src') + '&images=1')
        $(this).prop('hidden', true)
    })

    $('.js-detail-fermer').on('click', fermer)

    $(document).on('keydown', function (e) {
        if (e.key === 'Escape') fermer()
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
