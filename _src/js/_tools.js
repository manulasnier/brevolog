// OUTILS JS

const focusables = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'

export function popup(pop) {
    pop.data('opener', document.activeElement)

    if (!pop.attr('role')) pop.attr('role', 'dialog')
    pop.attr('aria-modal', 'true')
    pop.attr('tabindex', '-1')

    $('body').addClass('mode-popup')
    pop.addClass('open')

    let first = pop.find(focusables).not('.close-popup').first()
    if (first.length) {
        first.trigger('focus')
    } else {
        pop.trigger('focus')
    }

    $(document).off('mouseup.popup').on('mouseup.popup', function (e) {
        if (!pop.is(e.target) && pop.has(e.target).length === 0) {
            closePopup(pop)
        }
    })

    $(document).off('keydown.popup').on('keydown.popup', function (e) {
        if (e.key === 'Escape') {
            closePopup(pop)
            return
        }

        if (e.key !== 'Tab') return

        let items = pop.find(focusables).filter(':visible')
        if (!items.length) {
            e.preventDefault()
            return
        }

        let firstItem = items.first()[0]
        let lastItem = items.last()[0]

        if (e.shiftKey && (document.activeElement === firstItem || document.activeElement === pop[0])) {
            e.preventDefault()
            lastItem.focus()
        } else if (!e.shiftKey && document.activeElement === lastItem) {
            e.preventDefault()
            firstItem.focus()
        }
    })
}

export function closePopup(pop) {
    pop.removeClass('open')
    $('body').removeClass('mode-popup')
    $(document).off('mouseup.popup keydown.popup')

    let opener = pop.data('opener')
    if (opener && document.body.contains(opener)) opener.focus()
}

