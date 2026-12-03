package com.nongsan.repository;

import com.nongsan.entity.HotNews;
import org.springframework.data.jpa.repository.JpaRepository;
import org.springframework.stereotype.Repository;

@Repository
public interface HotNewsRepository extends JpaRepository<HotNews, Integer> {
}
