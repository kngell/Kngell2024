<header class="dashboard__header header">
    <div class="header__mobile-menu icon-container">
        <svg class="icon mobile-menu" aria-label="Mobile Menu" role="img">
            <use href="<?= $this->asset('img/icons-sprite.svg'); ?>#icon-mobile-menu" class="image">
            </use>
        </svg>
    </div>
    <div class="header__desktop-menu">
        <div class="header__desktop-menu--search-box">

            <form class="search-form" name="search-form" action="/admin/category-page/search" method="POST">
                <input type="hidden" name="csrfToken"
                    value="yiUGqdRUJBMGTZAEF_eh1bwAWsxqcUhPerjVVjOjcEBzZWFyY2gtZm9ybW5LN05qZFh1c2VhcmNoLWZvcm0xNzkwOTg2ODc5"><input
                    type="hidden" name="frm_name" value="search-form">
                <button class="btn btn--icon-only search-form__btn" type="submit">
                    <svg class="icon search">
                        <use href="<?= $this->asset('img/icons-sprite.svg'); ?>#icon-search" alt="search"
                            class="search">
                        </use>
                    </svg>
                </button>
                <input type="text" class="search-form__input" name="search" placeholder="Search ...">
            </form>
        </div>
        <div class="header__desktop-menu--icon-box">
            <div class="icon-container calendar">
                <svg class="icon calendar__icon" aria-label="Calendar" role="img">
                    <use href="<?= $this->asset('img/icons-sprite.svg'); ?>#icon-calendar" class="image">
                    </use>
                </svg>
            </div>
            <div class="icon-container notification">
                <svg class="icon notification__icon" aria-label="Notification" role="img">
                    <use href="<?= $this->asset('img/icons-sprite.svg'); ?>#icon-bell" class="image">
                    </use>
                </svg>
                <div class="icon-badge notification_badge">
                    <span>3</span>
                </div>
            </div>
            <div class="icon-container email">
                <svg class="icon email__icon" aria-label="Email" role="img">
                    <use href="<?= $this->asset('img/icons-sprite.svg'); ?>#icon-mail" class="image">
                    </use>
                </svg>
                <div class="icon-badge email__badge">
                    <span>64</span>
                </div>
            </div>
            <div class="icon-container img">
                <svg class="icon img__icon" aria-label="Image" role="img">
                    <use href="<?= $this->asset('img/icons-sprite.svg'); ?>#icon-img" class="image">
                    </use>
                </svg>
            </div>
        </div>
        <div class="header__desktop-menu--user-box">
            <div class="user-avatar">
                <div class="user-avatar__photo"></div>
                <div class="user-avatar__notification">
                    <svg class="icon avatar-notif__icon" aria-label="Avatar Notification" role="img">
                        <use href="<?= $this->asset('img/icons-sprite.svg'); ?>#icon-avatar-notif" class="image">
                        </use>
                    </svg>
                </div>
            </div>
            <div class="user-details">
                <span class="user-details__name">Jay Hargudson</span>
                <span class="user-details__position">Manager</span>
            </div>
            <div class="icon-container dropdown">
                <svg class="icon arrow-down" aria-label="Arrow Down" role="img">
                    <use href="<?= $this->asset('img/icons-sprite.svg'); ?>#icon-chevron-down" class="image">
                    </use>
                </svg>
            </div>
        </div>
    </div>
</header>