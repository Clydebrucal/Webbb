/** Provides reduced-motion-aware transitions for filtered lists and panels. */
(function () {
  var activeAnimations = new WeakMap();
  var activeItemAnimations = new WeakMap();
  var reducedMotion = window.matchMedia
    ? window.matchMedia('(prefers-reduced-motion: reduce)')
    : { matches: false };

  window.beanStackFilterMotion = {
    /** Applies a view update and animates changed height and newly visible items. */
    run: function (container, items, update, enabled) {
      var elements = Array.from(items || []);
      if (
        !enabled ||
        !container ||
        typeof container.animate !== 'function' ||
        reducedMotion.matches
      ) {
        update();
        return;
      }

      var fromHeight = container.getBoundingClientRect().height;
      var previousAnimation = activeAnimations.get(container);
      if (previousAnimation) {
        activeAnimations.delete(container);
        previousAnimation.cancel();
      }
      var visibleBefore = new Set(
        elements.filter(function (item) {
          return !item.hidden;
        }),
      );

      update();

      var toHeight = container.getBoundingClientRect().height;
      if (Math.abs(toHeight - fromHeight) > 1) {
        var animation = container.animate(
          [{ height: fromHeight + 'px' }, { height: toHeight + 'px' }],
          { duration: 280, easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)' },
        );
        activeAnimations.set(container, animation);
        animation.onfinish = function () {
          if (activeAnimations.get(container) === animation) activeAnimations.delete(container);
        };
      }

      var entering = elements.filter(function (item) {
        return !item.hidden && !visibleBefore.has(item);
      });
      entering.forEach(function (item, index) {
        if (typeof item.animate !== 'function') return;
        var previousItemAnimation = activeItemAnimations.get(item);
        if (previousItemAnimation) {
          activeItemAnimations.delete(item);
          previousItemAnimation.cancel();
        }
        var itemAnimation = item.animate(
          [
            { opacity: 0, transform: 'translateY(8px) scale(0.985)' },
            { opacity: 1, transform: 'translateY(0) scale(1)' },
          ],
          {
            duration: 230,
            delay: Math.min(index * 18, 90),
            easing: 'cubic-bezier(0.2, 0.7, 0.2, 1)',
          },
        );
        activeItemAnimations.set(item, itemAnimation);
        itemAnimation.onfinish = function () {
          if (activeItemAnimations.get(item) === itemAnimation) activeItemAnimations.delete(item);
        };
      });
    },
  };
})();
