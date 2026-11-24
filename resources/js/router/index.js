import { createRouter, createWebHistory } from 'vue-router';
import CmsDashboardView from '../views/CmsDashboardView.vue';
import LoginView from '../views/LoginView.vue';

const routes = [
  {
    path: '/',
    name: 'cms.dashboard',
    component: CmsDashboardView,
    meta: { requiresAuth: true, title: 'Přehled článků — IP_CMS' },
  },
  {
    path: '/login',
    name: 'cms.login',
    component: LoginView,
    meta: { guestOnly: true, title: 'Přihlášení — IP_CMS' },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior() {
    return { top: 0 };
  },
});

router.beforeEach((to, from, next) => {
  if (to.meta.title) {
    document.title = to.meta.title;
  }

  const token = localStorage.getItem('cms_auth_token');

  if (to.meta.requiresAuth && !token) {
    next({ name: 'cms.login' });
  } else if (to.meta.guestOnly && token) {
    next({ name: 'cms.dashboard' });
  } else {
    next();
  }
});

export default router;
